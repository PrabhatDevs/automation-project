<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nexus Pro | Admin Dashboard</title>
<meta name="csrf-token" content="{{ csrf_token() }}">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* ===== SAME DESIGN (UNCHANGED) ===== */
:root {
    --nexus-indigo:#6366f1;
    --nexus-glass:rgba(255,255,255,0.75);
}
body {
    font-family:'Plus Jakarta Sans',sans-serif;
    background:#f8fafc;
}
.sidebar {
    width:280px;height:100vh;position:fixed;
    background:var(--nexus-glass);
    backdrop-filter:blur(18px);
    padding:2rem 1.5rem;
}
.main-content { margin-left:280px; }
.glass-card {
    background:var(--nexus-glass);
    backdrop-filter:blur(12px);
    border-radius:22px;
    box-shadow:0 10px 40px rgba(0,0,0,0.05);
}
.nav-link-nexus {
    padding:12px 16px;
    border-radius:12px;
    border:none;background:none;
    width:100%;text-align:left;
    color:#64748b;font-weight:600;
}
.nav-link-nexus.active {
    background:var(--nexus-indigo);
    color:#fff;
}
.view-section { display:none; }
.view-section.active { display:block; }
.st-badge {
    padding:5px 10px;
    font-size:.7rem;
    border-radius:8px;
    font-weight:700;
}
.st-uploaded { background:#dcfce7;color:#166534; }
</style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <h4 class="fw-bold mb-4">Nexus<span class="fw-light">Studio</span></h4>
    <button class="nav-link-nexus active" onclick="app.navigateTo('dashboard')">
        <i class="fas fa-grid-2 me-2"></i> Dashboard
    </button>
    <button class="nav-link-nexus" onclick="app.navigateTo('videos')">
        <i class="fas fa-film me-2"></i> My Gallery
    </button>
</aside>

<!-- MAIN -->
<main class="main-content p-4">

<header class="glass-card p-3 mb-4 d-flex justify-content-between align-items-center">
    <h5 class="fw-bold m-0" id="headerTitle">Dashboard</h5>
    <button class="btn btn-dark rounded-pill px-4" onclick="start()">
        <i class="fas fa-plus me-2"></i>Create Video
    </button>
</header>

<!-- DASHBOARD -->
<section id="view-dashboard" class="view-section active">

<div class="glass-card p-4 mb-4">
    <div id="videoLoader" class="glass-card p-4 text-center mb-4 d-none">
    <div class="spinner-border text-primary mb-3"></div>
    <p class="fw-bold m-0">Generating your video…</p>
    <p class="text-muted small">This may take 30–60 seconds</p>
</div>

    <h6 class="fw-bold mb-3">Recent Videos</h6>
    <table class="table align-middle">
        <thead>
            <tr class="text-muted small">
                <th>Video</th>
                <th>Date</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="videoRows"></tbody>
    </table>
</div>

</section>

<!-- GALLERY -->
<section id="view-videos" class="view-section">
<div class="glass-card p-4">
    <h5 class="fw-bold mb-4">🎬 Generated Videos</h5>
    <div class="row g-4" id="videoGallery"></div>
</div>
</section>

</main>

<script>
const app = {
    activeView:'dashboard',
    videos:[],

    init(){
        this.fetchVideos();
    },

    navigateTo(view){
        document.querySelectorAll('.view-section').forEach(v=>v.classList.remove('active'));
        document.getElementById('view-'+view).classList.add('active');
        document.getElementById('headerTitle').innerText =
            view.charAt(0).toUpperCase()+view.slice(1);
        document.querySelectorAll('.nav-link-nexus').forEach(b=>b.classList.remove('active'));
        document.querySelectorAll('.nav-link-nexus')
            .forEach(b=>{ if(b.innerText.toLowerCase().includes(view)) b.classList.add('active');});
    },

    async fetchVideos(){
        const res = await fetch('/api/videos');
        this.videos = await res.json();
        this.renderTable();
        this.renderGallery();
    },

    renderTable(){
        const el = document.getElementById('videoRows');
        el.innerHTML = this.videos.slice(0,5).map(v=>`
            <tr>
                <td class="fw-bold">Video #${v.id}</td>
                <td class="text-muted small">${v.created_at}</td>
                <td><span class="st-badge st-uploaded">Uploaded</span></td>
                <td>
                    <a href="${v.video_url}" target="_blank" class="btn btn-sm btn-light">
                        <i class="fas fa-play"></i>
                    </a>
                </td>
            </tr>
        `).join('') || `<tr><td colspan="4" class="text-center text-muted">No videos</td></tr>`;
    },

    renderGallery(){
        const grid = document.getElementById('videoGallery');
        if(!this.videos.length){
            grid.innerHTML='<p class="text-muted text-center">No videos yet</p>';
            return;
        }
        grid.innerHTML = this.videos.map(v=>`
            <div class="col-md-4 col-lg-3">
                <div class="glass-card p-2">
                    <video controls preload="metadata" style="width:100%;border-radius:16px">
                        <source src="${v.video_url}" type="video/mp4">
                    </video>
                    <div class="fw-bold small mt-2">Video #${v.id}</div>
                    <div class="text-muted extra-small">${v.created_at}</div>
                </div>
            </div>
        `).join('');
    }
};

window.onload = ()=>app.init();




let currentJobId = null;
let pollInterval = null;

function start() {
    const btn = event.target;
    btn.disabled = true;

    document.getElementById('videoLoader').classList.remove('d-none');

    fetch('/start-video', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document
                .querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            topic: 'Scary Stories',
            language: 'hi',
            duration: 60
        })
    })
    .then(res => res.json())
    .then(data => {
        currentJobId = data.job_id;
        pollStatus();
    });
}

function pollStatus() {
    pollInterval = setInterval(async () => {
        const res = await fetch(`/api/video-job/${currentJobId}`);
        const data = await res.json();

        if (data.status === 'video_generated') {
            clearInterval(pollInterval);
            console.log('Video ready at:', data.video_url);

            document.getElementById('videoLoader').classList.add('d-none');

            app.fetchVideos();      // refresh gallery
            app.navigateTo('videos');

            app.showToast(
                'Video Ready 🎬',
                'Your video has been generated successfully'
            );
        }

        if (data.status === 'failed') {
            clearInterval(pollInterval);
            document.getElementById('videoLoader').classList.add('d-none');
            app.showToast('Failed', 'Video generation failed');
        }

    }, 3000);
}
</script>




</body>
</html>
