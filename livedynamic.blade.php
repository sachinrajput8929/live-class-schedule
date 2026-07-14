 @php
$liveEscape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};



$now = \Illuminate\Support\Carbon::now('Asia/Kolkata');
 
$nowTime = $now->format('Y-m-d H:i:s');

$liveClassRow = DB::connection('mysql_second')
    ->table('schedule_live_class')
    ->select([
        'videourl',
        'topic',
        'subject',
        'faculty_name',
        'medium',
        'fromtime',
        'totime',
    ])
    ->where('status', 1)
    ->where('fromtime', '<=', $nowTime)
    ->where('totime', '>=', $nowTime)
    ->orderBy('fromtime', 'ASC')
    ->first();

if ($liveClassRow) {

    // Current live class
    $videoUrl = $liveClassRow->videourl;
    $classTitle = $liveClassRow->topic;
    $subject = $liveClassRow->subject;
    $faculty = $liveClassRow->faculty_name;
    $medium = $liveClassRow->medium;
    $scheduleTimeFrom = $liveClassRow->fromtime;
    $scheduleTimeTo = $liveClassRow->totime;

    $isLive = true;

} else {

    /*
     * Current live class नहीं है तो
     * सबसे नजदीकी upcoming class fetch करें।
     */
    $upcomingClassRow = DB::connection('mysql_second')
        ->table('schedule_live_class')
        ->select([
            'videourl',
            'topic',
            'subject',
            'faculty_name',
            'medium',
            'fromtime',
            'totime',
        ])
        ->where('status', 1)
        ->where('fromtime', '>', $nowTime)
        ->orderBy('fromtime', 'ASC')
        ->first();

    if ($upcomingClassRow) {

        // Nearest upcoming class
        $videoUrl = $upcomingClassRow->videourl;
        $classTitle = $upcomingClassRow->topic;
        $subject = $upcomingClassRow->subject;
        $faculty = $upcomingClassRow->faculty_name;
        $medium = $upcomingClassRow->medium;
        $scheduleTimeFrom = $upcomingClassRow->fromtime;
        $scheduleTimeTo = $upcomingClassRow->totime;

        $isLive = false;

    } else {

        // कोई live या upcoming class नहीं मिली
        $videoUrl = 'No';
        $classTitle = 'No Upcoming Class';
        $subject = 'No';
        $faculty = 'No';
        $medium = 'No';
        $scheduleTimeFrom = $nowTime;
        $scheduleTimeTo = $now->copy()
            ->addHour()
            ->format('Y-m-d H:i:s');

        $isLive = false;
    }
}
 
 
 






$isLive = $isLive ?? true;
 
$viewers = isset($viewers) && is_numeric($viewers) ? (int) $viewers : 1842;

$enforceLiveSync = $enforceLiveSync ?? true;


$scheduleTimezoneName = $scheduleTimezoneName ?? 'Asia/Kolkata';
$scheduleTimezone = new \DateTimeZone($scheduleTimezoneName);
$scheduleStart = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $scheduleTimeFrom, $scheduleTimezone);
$scheduleEnd = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $scheduleTimeTo, $scheduleTimezone);

if (!$scheduleStart || !$scheduleEnd || $scheduleEnd <= $scheduleStart) {
    throw new \InvalidArgumentException('Invalid live schedule: scheduleTimeTo must be after scheduleTimeFrom.');
}

$streamStartedAt = $scheduleStart->format(\DateTimeInterface::ATOM);
$streamEndsAt = $scheduleEnd->format(\DateTimeInterface::ATOM);
$classDate = $scheduleStart->format('j F Y');
$classTime = $scheduleStart->format('g:i A') . ' - ' . $scheduleEnd->format('g:i A');
$serverNowMilliseconds = (int) round(microtime(true) * 1000);

$upcomingVideos = DB::connection('mysql_second')
    ->table('schedule_live_class')
    ->select(
        'topic',
        'medium',
        'faculty_name',
        'fromtime',
        'totime',
        'videourl'
    )
    ->where('status', 1)
    ->where('fromtime', '>', $now->format('Y-m-d H:i:s'))
    ->orderBy('fromtime', 'ASC')
    ->limit(3)
    ->get()
    ->map(function ($row) {

        return [
            'title'    => $row->topic,
            'medium'   => $row->medium,
            'faculty'  => $row->faculty_name,
            'date'     => date('d M Y', strtotime($row->fromtime)),
            'timefrom' => date('h:i A', strtotime($row->fromtime)),
            'timeto'   => date('h:i A', strtotime($row->totime)),
            'url'      => $row->videourl,
        ];

    })
    ->toArray();
    

if ($upcomingVideos instanceof \Illuminate\Support\Collection) {
    $upcomingVideos = $upcomingVideos->all();
}
$upcomingVideos = array_map(static function ($item) {
    if (is_object($item) && method_exists($item, 'toArray')) {
        $item = $item->toArray();
    }
    return array_merge([
        'title' => '', 'medium' => '', 'faculty' => '', 'date' => '',
        'timefrom' => '', 'timeto' => '', 'url' => '#',
    ], (array) $item);
}, is_array($upcomingVideos) ? $upcomingVideos : []);
@endphp

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{!! $liveEscape($classTitle) !!}</title>
  <!--<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">-->
  <!--<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">-->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <style>
    :root{--primary:#dc2941;--primary-dark:#ba1e34;--ink:#172033;--muted:#6f7889;--line:#e1e6ee;--surface:#fff;--page:#f4f6f9}
    *{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font-family:Inter,sans-serif}.vlive-page{width:min(1280px,calc(100vw - 32px));max-width:none;position:relative;left:50%;transform:translateX(-50%);margin:38px 0 60px}.vlive-brand-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}.vlive-brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:1.05rem}.brand-icon{width:38px;height:38px;border-radius:11px;background:var(--primary);color:#fff;display:grid;place-items:center}.vlive-secure{font-size:.74rem;color:var(--muted)}
    .vlive-player{position:relative;aspect-ratio:16/8.8;background:#101217;border-radius:18px;overflow:hidden;border:1px solid #d7dde6}.vlive-player video{display:block;width:100%;height:100%;object-fit:contain;background:#101217}.vlive-player:fullscreen{border-radius:0;border:0}.vlive-player:fullscreen video{height:100vh}.vlive-top-bar{position:absolute;z-index:3;left:18px;right:18px;top:16px;display:flex;justify-content:space-between;pointer-events:none;transition:.25s}.vlive-live-badge{display:inline-flex;align-items:center;background:var(--primary);color:#fff;padding:7px 11px;border-radius:7px;font-size:.7rem;font-weight:800;letter-spacing:.08em}.vlive-dot{width:7px;height:7px;border-radius:50%;background:#fff;margin-right:7px;animation:pulse 1.2s infinite}@keyframes pulse{50%{opacity:.35}}.vlive-viewer-badge{background:rgba(12,15,21,.72);color:#fff;border:1px solid rgba(255,255,255,.2);backdrop-filter:blur(8px);padding:7px 10px;border-radius:7px;font-size:.72rem}
    .vlive-center-play{position:absolute;z-index:4;inset:0;margin:auto;width:66px;height:66px;border:1px solid rgba(255,255,255,.65);border-radius:50%;background:rgba(16,18,23,.62);color:#fff;font-size:1.55rem;display:none;place-items:center}.vlive-player.vlive-paused .vlive-center-play{display:grid}.vlive-player.vlive-playing .vlive-center-play{display:none!important}.vlive-controls{position:absolute;z-index:4;left:0;right:0;bottom:0;padding:42px 18px 16px;background:linear-gradient(transparent,rgba(5,7,11,.9));transition:.25s}.vlive-player.vlive-controls-hidden .vlive-controls,.vlive-player.vlive-controls-hidden .vlive-top-bar{opacity:0;pointer-events:none}.vlive-progress{height:5px;background:rgba(255,255,255,.3);border-radius:10px;cursor:pointer;overflow:visible}.vlive-progress-fill{height:100%;width:0;background:var(--primary);border-radius:10px;position:relative}.vlive-progress-fill:after{content:"";position:absolute;right:-5px;top:-4px;width:13px;height:13px;border-radius:50%;background:#fff;border:3px solid var(--primary)}.vlive-control-line{display:flex;align-items:center;gap:17px;margin-top:13px}.vlive-control-btn{border:0;background:transparent;color:#fff;padding:0;font-size:1.1rem;line-height:1}.vlive-time{color:#f1f3f6;font-size:.72rem}.vlive-live-text{border:0;background: #ff1212f7;font-size:.67rem;color:#ffffff;font-weight:800;padding:4px 6px;border-radius:5px}.vlive-live-text.vlive-behind{background:rgba(255,255,255,.17);color:#fff}.vlive-grow{flex:1}.vlive-quality{color:#fff;border:1px solid rgba(255,255,255,.55);font-size:.6rem;padding:2px 4px;border-radius:3px;font-weight:800}.vlive-volume-range{width:70px;height:4px;accent-color:var(--primary)}
    .vlive-details{background:var(--surface);border:1px solid var(--line);border-top:0;margin:8px 12px;border-radius:0 0 16px 16px;padding:22px 24px;display:grid;grid-template-columns:1fr auto;gap:25px;align-items:center}.eyebrow{font-size:.66rem;color:var(--primary);font-weight:800;letter-spacing:.11em;text-transform:uppercase}.vlive-details h1{font-size:clamp(1.1rem,2.2vw,1.5rem);line-height:1.3;margin:6px 0 8px;font-weight:800}.vlive-meta{display:flex;flex-wrap:wrap;gap:8px 18px;color:var(--muted);font-size:.76rem}.vlive-meta i{color:#9ba4b3;margin-right:5px}.vlive-schedule{display:flex;align-items:center;gap:12px;border-left:1px solid var(--line);padding-left:24px;min-width:230px}.vlive-schedule-icon{width:42px;height:42px;border-radius:11px;background:#fff0d8;color:#ba7100;display:grid;place-items:center}.vlive-schedule small{display:block;color:var(--muted);font-size:.65rem;margin-bottom:3px}.vlive-schedule strong{font-size:.78rem}.vlive-stream-note{text-align:center;color:#788192;font-size:.7rem;margin:12px 0 0}.vlive-stream-note i{color:#18a968}
    .vlive-upcoming{margin-top:30px}.vlive-section-head{display:flex;align-items:end;justify-content:space-between;margin-bottom:13px}.vlive-section-head h2{font-size:1.12rem;font-weight:800;margin:0}.vlive-section-head p{color:var(--muted);font-size:.74rem;margin:4px 0 0}.vlive-all-link{color:#354052;text-decoration:none;font-size:.75rem;font-weight:700}.vlive-video-card{display:flex;gap:12px;background:#fff;border:1px solid var(--line);border-radius:13px;padding:10px;height:100%;text-decoration:none;color:var(--ink);transition:.2s}.vlive-video-card:hover{color:var(--ink);border-color:#b9c2d0;transform:translateY(-2px)}.vlive-thumb{width:116px;min-width:116px;height:74px;border-radius:9px;background:linear-gradient(135deg,#29344a,#8793a8);display:grid;place-items:center;color:#fff;position:relative}.vlive-thumb i{font-size:2.25rem}.vlive-duration{position:absolute;right:5px;bottom:4px;background:rgba(0,0,0,.7);padding:2px 5px;border-radius:3px;font-size:.57rem}.vlive-card-data{min-width:0;padding-top:2px}.vlive-card-data small{ color:#c57606;font-weight:800;letter-spacing:.05em}.vlive-card-data h3{font-size:.78rem;line-height:1.35;font-weight:700;margin:5px 0 6px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.vlive-faculty{font-size:.64rem;color:var(--muted)}.vlive-error-box{position:absolute;z-index:5;inset:0;background:#151922;color:#fff;display:none;place-items:center;text-align:center;padding:20px}.vlive-error-box.show{display:grid}.vlive-error-box i{font-size:2rem;color:#ff7184}.vlive-error-box p{font-size:.8rem;color:#aeb5c1;max-width:430px;margin:8px auto 0}
    .vlive-schedule-status{position:absolute;z-index:5;inset:0;background:#151922;color:#fff;display:none;place-items:center;text-align:center;padding:20px}.vlive-schedule-status.show{display:grid}.vlive-schedule-status i{font-size:2rem;color:#ffbd4a}.vlive-schedule-status p{font-size:.8rem;color:#aeb5c1;max-width:430px;margin:8px auto 0}
    @media(max-width:767px){.vlive-page{width: calc(93vw - 18px);;margin:18px 0 35px}.vlive-brand-row{margin-bottom:12px}.vlive-secure{display:none}.vlive-player{aspect-ratio:16/10;border-radius:13px}.vlive-details{margin:0 6px;padding:17px 15px;grid-template-columns:1fr}.vlive-schedule{border-left:0;border-top:1px solid var(--line);padding:13px 0 0;min-width:0}.vlive-control-line{gap:13px}.vlive-volume-range,.vlive-time,.vlive-quality{display:none}.vlive-controls{padding-left:12px;padding-right:12px}.vlive-viewer-badge{display:none}.vlive-center-play{width:40px;height:40px}.vlive-section-head .vlive-all-link{display:none}.vlive-thumb{width:108px;min-width:108px;height:70px}}
  </style>
</head>
<body>
  <main class="vlive-page">
      
      
      
@if(!empty($liveClassRow))
    <header class="vlive-brand-row">
        
      <div class="vlive-brand"><img src="https://vedantaiasacademy.co.in//image/logoo.png" style="width: 5%;
    background: #00147f;
    padding: 2px;
    border-radius: 6px;">VEDANTA IAS ACADEMY<span class="text-danger">LIVE</span>
    

  </div>
 

     </header>
     <h4 class="vlive-brand" id="currentTime2"> {{ now()->format('h:i:s A') }}</h4>

<script>
    function updateTime() {
        const now = new Date();

        document.getElementById('currentTime2').innerHTML =
            now.toLocaleTimeString('en-IN', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
    }

    updateTime();
    setInterval(updateTime, 1000);
</script>



    <section class="vlive-player vlive-paused{!! $liveEscape($enforceLiveSync ? ' vlive-live-locked' : '') !!}" id="player" aria-label="Live class video player">
      <video id="video" playsinline preload="metadata"></video>
      <div class="vlive-top-bar">
        @if ($isLive)<span class="vlive-live-badge"><span class="vlive-dot"></span>LIVE CLASS</span>@endif
        <span class="vlive-viewer-badge"><i class="bi bi-eye me-1"></i><span id="viewerCount">{!! $liveEscape(number_format($viewers)) !!}</span> watching</span>
      </div>
      <button class="vlive-center-play" id="centerPlay" type="button" aria-label="Play video"><i class="bi bi-play-fill"></i></button>
      <div class="vlive-schedule-status" id="scheduleStatus"><div><i class="bi bi-clock-history"></i><h3 class="h6 mt-3 mb-0" id="scheduleStatusTitle"></h3><p id="scheduleStatusText"></p></div></div>
      <div class="vlive-error-box" id="errorBox"><div><i class="bi bi-exclamation-circle"></i><h3 class="h6 mt-3 mb-0">Video could not be loaded</h3><p>Check the video URL, file permissions and CORS settings, then reload the page.</p></div></div>
      <div class="vlive-controls" id="controls">
        <div class="vlive-progress" id="progress" role="slider" aria-label="Video progress"><div class="vlive-progress-fill" id="progressFill"></div></div>
        <div class="vlive-control-line">
          <button class="vlive-control-btn" id="playBtn" type="button" aria-label="Play"><i class="bi bi-play-fill"></i></button>
          <button class="vlive-control-btn" id="muteBtn" type="button" aria-label="Mute"><i class="bi bi-volume-up-fill"></i></button>
          <input class="vlive-volume-range" id="volume" type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
          <span class="vlive-time"><span id="currentTime">00:00</span> / <span id="duration">00:00</span></span>
          @if ($isLive)<button class="vlive-live-text" id="goLiveBtn" type="button"><i class="bi bi-circle-fill me-1"></i><span id="liveText">LIVE</span></button>@endif
          <span class="vlive-grow"></span><span class="vlive-quality">HD</span>
          <button class="vlive-control-btn" id="fullBtn" type="button" aria-label="Fullscreen"><i class="fa fa-arrows-alt" aria-hidden="true"></i></button>
        </div>
      </div>
    </section>

    <section class="vlive-details">
      <div><div class="eyebrow">{!! $liveEscape($subject) !!}-({!! $liveEscape($medium) !!})</div><h1>{!! $liveEscape($classTitle) !!}</h1><div class="vlive-meta"><span><i class="bi bi-person"></i>{!! $liveEscape($faculty) !!}</span><span><i class="bi bi-file-earmark-text"></i>VEDANTA IAS ACADEMY</span><span><i class="bi bi-patch-check"></i>Session streamed live</span></div></div>
      <div class="vlive-schedule"><span class="vlive-schedule-icon"><i class="bi bi-calendar-event"></i></span><div><small><i class="bi bi-broadcast me-1"></i>LIVE RUNING  SCHEDULED </small><strong>{!! $liveEscape($classDate) !!}   {!! $liveEscape($classTime) !!}</strong></div></div>
    </section>
    @endif
    
    
@if(!empty($upcomingVideos))
    <section class="vlive-upcoming">
      <div class="vlive-section-head"><div><h2> <i class="bi bi-broadcast me-1"></i> UPCOMING  SCHEDULED LIVE CLASS</h2><p>Next scheduled lectures in your course</p></div><a class="all-link" href="#">View schedule <i class="bi bi-arrow-right ms-1"></i></a></div>
      <div class="row g-3">
        @foreach ($upcomingVideos as $item)
          <div class="col-12 col-md-6 col-xl-4">
            <a class="vlive-video-card" href="{!! $liveEscape($item['url'] ?? '#') !!}">
              <span class="vlive-thumb"><i class="bi bi-play-circle"></i> 
            </span><span class="vlive-card-data"><small>{!! $liveEscape($item['date']) !!}  - {!! $liveEscape($item['timefrom']) !!}-{!! $liveEscape($item['timeto']) !!}</small>
            <h3>{!! $liveEscape($item['title'] ?? '') !!}- {!! $liveEscape($item['medium'] ?? '') !!}</h3>
            <span class="vlive-faculty"><i class="bi bi-person me-1"></i>{!! $liveEscape($item['faculty'] ?? '') !!}</span></span></a>
          </div>
        @endforeach
      </div>
    </section>
    
   @endif
  </main>

  <script src="https://cdn.jsdelivr.net/npm/hls.js@1"></script>
  <script>
    const VIDEO_URL = {!! json_encode($videoUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const STREAM_STARTED_AT = {!! json_encode($streamStartedAt, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const STREAM_ENDS_AT = {!! json_encode($streamEndsAt, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const SERVER_NOW_MS = {!! $liveEscape($serverNowMilliseconds) !!};
    const ENFORCE_LIVE_SYNC = {!! $liveEscape($enforceLiveSync ? 'true' : 'false') !!};
    const video=document.getElementById('video'),player=document.getElementById('player'),playBtn=document.getElementById('playBtn'),centerPlay=document.getElementById('centerPlay'),muteBtn=document.getElementById('muteBtn'),volume=document.getElementById('volume'),progress=document.getElementById('progress'),fill=document.getElementById('progressFill'),errorBox=document.getElementById('errorBox');
    const scheduleStatus=document.getElementById('scheduleStatus'),pageLoadedAt=Date.now(),streamStartMs=new Date(STREAM_STARTED_AT).getTime(),streamEndMs=new Date(STREAM_ENDS_AT).getTime();
    let hideTimer,liveEdge=0,initialSyncDone=false;
    function serverNow(){return SERVER_NOW_MS+(Date.now()-pageLoadedAt)}
    function schedulePhase(){const now=serverNow();return now<streamStartMs?'upcoming':(now>=streamEndMs?'ended':'live')}
    function showScheduleStatus(phase){
      if(!ENFORCE_LIVE_SYNC||phase==='live'){scheduleStatus.classList.remove('show');return}
      const start=new Date(STREAM_STARTED_AT).toLocaleString('en-IN',{dateStyle:'medium',timeStyle:'short'});
      document.getElementById('scheduleStatusTitle').textContent=phase==='upcoming'?'Class has not started yet':'This live class has ended';
      document.getElementById('scheduleStatusText').textContent=phase==='upcoming'?'Scheduled start: '+start:'The scheduled live window is closed.';
      scheduleStatus.classList.add('show');
    }
    function loadVideo(url){
      if(/\.m3u8($|\?)/i.test(url)){if(video.canPlayType('application/vnd.apple.mpegurl')){video.src=url}else if(window.Hls&&Hls.isSupported()){const hls=new Hls();hls.loadSource(url);hls.attachMedia(video);hls.on(Hls.Events.ERROR,(_,d)=>{if(d.fatal)showError()})}else showError()}
      else video.src=url;
    }
    function setPlayingUI(){const playing=!video.paused&&!video.ended;player.classList.toggle('vlive-playing',playing);player.classList.toggle('vlive-paused',!playing);playBtn.innerHTML='<i class="bi '+(playing?'bi-pause-fill':'bi-play-fill')+'"></i>';playBtn.setAttribute('aria-label',playing?'Pause':'Play')}
    function togglePlay(){if(ENFORCE_LIVE_SYNC&&schedulePhase()!=='live'){enforceSchedule();return}if(video.paused){video.play().catch(showError)}else video.pause()}
    function formatTime(value){if(!Number.isFinite(value))return'00:00';const h=Math.floor(value/3600),m=Math.floor(value%3600/60),s=Math.floor(value%60);return(h?String(h).padStart(2,'0')+':':'')+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0')}
    function calculateLiveEdge(){if(!ENFORCE_LIVE_SYNC||!video.duration)return video.duration||0;const scheduledSeconds=(streamEndMs-streamStartMs)/1000;return Math.min(Math.max(0,(serverNow()-streamStartMs)/1000),scheduledSeconds,video.duration)}
    function syncToLive(){liveEdge=calculateLiveEdge();if(schedulePhase()==='live'&&liveEdge>0)video.currentTime=Math.max(0,liveEdge-.25);updateProgress()}
    function enforceSchedule(){const phase=schedulePhase();showScheduleStatus(phase);if(phase!=='live'){if(!video.paused)video.pause();if(phase==='ended'&&video.duration)video.currentTime=calculateLiveEdge();return false}return true}
    function updateProgress(){liveEdge=calculateLiveEdge();if(ENFORCE_LIVE_SYNC&&video.currentTime>liveEdge+1)video.currentTime=liveEdge;const pct=video.duration?(video.currentTime/video.duration)*100:0;fill.style.width=pct+'%';document.getElementById('currentTime').textContent=formatTime(video.currentTime);document.getElementById('duration').textContent=ENFORCE_LIVE_SYNC?'LIVE':formatTime(video.duration);const b=document.getElementById('goLiveBtn');if(b){const behind=liveEdge-video.currentTime>3;b.classList.toggle('vlive-behind',behind);document.getElementById('liveText').textContent=behind?'GO LIVE':'LIVE'}}
    function showError(){errorBox.classList.add('show')}
    function scheduleHide(){clearTimeout(hideTimer);player.classList.remove('vlive-controls-hidden');if(!video.paused)hideTimer=setTimeout(()=>player.classList.add('vlive-controls-hidden'),2500)}
    playBtn.onclick=togglePlay;centerPlay.onclick=togglePlay;video.onclick=togglePlay;video.onplay=()=>{setPlayingUI();scheduleHide()};video.onpause=()=>{setPlayingUI();player.classList.remove('vlive-controls-hidden')};video.ontimeupdate=updateProgress;video.onloadedmetadata=()=>{if(ENFORCE_LIVE_SYNC&&!initialSyncDone){if(enforceSchedule())syncToLive();initialSyncDone=true}updateProgress()};video.onerror=showError;
    muteBtn.onclick=()=>{video.muted=!video.muted;muteBtn.innerHTML='<i class="bi '+(video.muted?'bi-volume-mute-fill':'bi-volume-up-fill')+'"></i>';volume.value=video.muted?0:video.volume};volume.oninput=()=>{video.volume=volume.value;video.muted=volume.value==0;muteBtn.innerHTML='<i class="bi '+(video.muted?'bi-volume-mute-fill':'bi-volume-up-fill')+'"></i>'};
    progress.onclick=e=>{if(!video.duration)return;const r=progress.getBoundingClientRect();let target=((e.clientX-r.left)/r.width)*video.duration;if(ENFORCE_LIVE_SYNC)target=Math.min(target,calculateLiveEdge());video.currentTime=Math.max(0,target)};const goLiveBtn=document.getElementById('goLiveBtn');if(goLiveBtn)goLiveBtn.onclick=syncToLive;document.getElementById('fullBtn').onclick=()=>document.fullscreenElement?document.exitFullscreen():player.requestFullscreen?.();player.onmousemove=scheduleHide;player.ontouchstart=scheduleHide;
    video.addEventListener('seeking',()=>{if(ENFORCE_LIVE_SYNC){const edge=calculateLiveEdge();if(video.currentTime>edge+.25)video.currentTime=edge}});
    document.addEventListener('visibilitychange',()=>{if(!document.hidden&&ENFORCE_LIVE_SYNC){enforceSchedule();const edge=calculateLiveEdge();if(video.currentTime>edge)video.currentTime=edge}});
    setInterval(()=>{if(!ENFORCE_LIVE_SYNC)return;if(!enforceSchedule())return;const edge=calculateLiveEdge();if(video.currentTime>edge+1)video.currentTime=edge},2000);
    setInterval(()=>{const el=document.getElementById('viewerCount');if(el)el.textContent=({!! $liveEscape((int)$viewers) !!}+Math.floor(Math.random()*24)).toLocaleString()},4000);
    showScheduleStatus(schedulePhase());loadVideo(VIDEO_URL);setPlayingUI();
  </script>
</body>
</html>






