<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexus Pro | Admin Dashboard</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- 
      Chosen Palette: "Ethereal Obsidian"
      - Background: Light Slate / Blue-Gray
      - Accents: Electric Indigo (#6366f1)
      - Glass: Translucent White (Backdrop Blur)
    -->

    <style>
        :root {
            --nexus-indigo: #6366f1;
            --nexus-indigo-soft: rgba(99, 102, 241, 0.08);
            --nexus-rose: #f43f5e;
            --nexus-emerald: #10b981;
            --nexus-glass: rgba(255, 255, 255, 0.7);
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.03) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.03) 0px, transparent 50%);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* --- SIDEBAR LOGIC --- */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1060;
            background: var(--nexus-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-right: 1px solid rgba(0, 0, 0, 0.05);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
        }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.1);
            backdrop-filter: blur(4px);
            z-index: 1050;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
        }

        .btn-close-sidebar {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: rgba(0,0,0,0.05);
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .btn-close-sidebar:hover { background: var(--nexus-rose); color: white; }

        /* --- MAIN VIEWPORT --- */
        .main-content {
            margin-left: var(--sidebar-width);
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: margin-left 0.4s ease;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; }
        }

        .content-body {
            flex-grow: 1;
            padding: 2.5rem;
        }

        @media (max-width: 768px) {
            .content-body { padding: 1.5rem; }
        }

        /* --- GLASS COMPONENTS --- */
        .glass-card {
            background: var(--nexus-glass);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 24px;
            box-shadow: 0 10px 40px -10px rgba(0,0,0,0.04);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
        }

        .glass-card:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 20px 60px -15px rgba(99, 102, 241, 0.1);
        }

        .nav-link-nexus {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
            margin-bottom: 0.5rem;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
        }

        .nav-link-nexus:hover { background: var(--nexus-indigo-soft); color: var(--nexus-indigo); }
        .nav-link-nexus.active { background: var(--nexus-indigo); color: white; box-shadow: 0 8px 20px -6px rgba(99, 102, 241, 0.4); }

        /* --- FOOTER STYLING --- */
        .nexus-footer {
            background: var(--nexus-glass);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1.5rem 2.5rem;
            margin-top: auto;
        }

        /* --- CHART & VIZ --- */
        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 280px;
        }

        /* --- ANIMATIONS --- */
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(1deg); }
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
            70% { transform: scale(1); box-shadow: 0 0 0 20px rgba(99, 102, 241, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
        }

        .animate-float { animation: float 6s ease-in-out infinite; }
        .pulse-btn { animation: pulse-ring 2s infinite; }

        .view-section { display: none; opacity: 0; transform: translateY(15px); transition: 0.4s ease-out; }
        .view-section.active { display: block; opacity: 1; transform: translateY(0); }

        /* --- STATUS TAGS --- */
        .st-badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .st-uploaded { background: #dcfce7; color: #166534; }
        .st-draft { background: #fef9c3; color: #854d0e; }
        .st-failed { background: #fee2e2; color: #991b1b; }

        /* --- SCROLLBAR --- */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body>

    <!-- Sidebar Backdrop -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="app.toggleSidebar()"></div>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <!-- Close Button (Mobile Only) -->
        <button class="btn-close-sidebar d-lg-none" onclick="app.toggleSidebar()">
            <i class="fas fa-times"></i>
        </button>

        <div class="mb-5 px-1">
            <h4 class="fw-bold d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: var(--nexus-indigo) !important;">
                    <i class="fas fa-play fa-xs"></i>
                </div>
                Nexus<span class="fw-light text-muted">Studio</span>
            </h4>
        </div>

        <nav class="flex-grow-1">
            <button class="nav-link-nexus active" onclick="app.navigateTo('dashboard')">
                <i class="fas fa-grid-2"></i> Dashboard
            </button>
            <button class="nav-link-nexus" onclick="app.navigateTo('videos')">
                <i class="fas fa-film"></i> My Gallery
            </button>
            <button class="nav-link-nexus">
                <i class="fas fa-chart-line"></i> Analytics
            </button>
            <button class="nav-link-nexus">
                <i class="fas fa-gear"></i> Settings
            </button>
        </nav>

        <div class="mt-auto pt-4 border-top">
            <button class="btn btn-light w-100 rounded-4 mb-4 d-flex align-items-center justify-content-center gap-2 border-0" onclick="app.toggleState()">
                <i class="fas fa-wand-magic-sparkles text-primary"></i> 
                <span id="stateBtnLabel" class="small fw-bold">Toggle Empty UI</span>
            </button>
            <div class="d-flex align-items-center gap-3 px-2">
                <div class="rounded-circle bg-secondary-subtle d-flex align-items-center justify-content-center fw-bold text-muted" style="width: 38px; height: 38px; font-size: 0.8rem;">AR</div>
                <div class="small">
                    <p class="m-0 fw-bold">Alex Rivera</p>
                    <p class="m-0 text-muted" style="font-size: 0.7rem;">Super Admin</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- MAIN VIEWPORT -->
    <main class="main-content">
        
        <!-- HEADER -->
        <header class="container-fluid px-4 py-3 sticky-top glass-card border-0 rounded-0 border-bottom d-flex justify-content-between align-items-center" style="z-index: 1000;">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light rounded-3 d-lg-none" onclick="app.toggleSidebar()">
                    <i class="fas fa-bars-staggered"></i>
                </button>
                <h5 class="fw-bold m-0" id="headerTitle">Dashboard</h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="d-none d-md-flex align-items-center bg-light px-3 py-1 rounded-pill gap-2 me-2">
                    <div class="bg-success rounded-circle" style="width: 8px; height: 8px;"></div>
                    <span class="extra-small text-muted fw-bold" style="font-size: 0.7rem;">SYSTEM ACTIVE</span>
                </div>
                <button class="btn btn-dark px-4 py-2 rounded-4 fw-bold shadow-sm d-flex align-items-center gap-2 transition" onclick="start()">
                    <i class="fas fa-plus small"></i> <span class="d-none d-sm-inline">Create Video</span><span class="d-sm-none">New</span>
                </button>
            </div>
        </header>

        <!-- CONTENT BODY -->
        <div class="content-body">
            
            <!-- VIEW: LIVE DASHBOARD -->
            <section id="view-dashboard" class="view-section active">
                <!-- Top Metrics -->
                <div class="row g-4 mb-5">
                    <div class="col-sm-6 col-xl-3">
                        <div class="glass-card p-4">
                            <div class="d-flex justify-content-between mb-3">
                                <div class="p-2 bg-primary-subtle rounded-3 text-primary"><i class="fas fa-video"></i></div>
                                <span class="text-success extra-small fw-bold">+15%</span>
                            </div>
                            <p class="text-muted small fw-bold mb-1">TOTAL VIDEOS</p>
                            <h2 class="fw-bold m-0 tracking-tight">2,842</h2>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="glass-card p-4">
                            <div class="d-flex justify-content-between mb-3">
                                <div class="p-2 bg-warning-subtle rounded-3 text-warning"><i class="fas fa-file-signature"></i></div>
                                <span class="text-muted extra-small">Active</span>
                            </div>
                            <p class="text-muted small fw-bold mb-1">DRAFT VIDEOS</p>
                            <h2 class="fw-bold m-0 tracking-tight">56</h2>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="glass-card p-4">
                            <div class="d-flex justify-content-between mb-3">
                                <div class="p-2 bg-success-subtle rounded-3 text-success"><i class="fas fa-cloud-check"></i></div>
                                <span class="text-success extra-small fw-bold">Live</span>
                            </div>
                            <p class="text-muted small fw-bold mb-1">UPLOADED</p>
                            <h2 class="fw-bold m-0 tracking-tight">2,760</h2>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="glass-card p-4 border-danger-subtle">
                            <div class="d-flex justify-content-between mb-3">
                                <div class="p-2 bg-danger-subtle rounded-3 text-danger"><i class="fas fa-triangle-exclamation"></i></div>
                                <span class="text-danger extra-small fw-bold">Critical</span>
                            </div>
                            <p class="text-muted small fw-bold mb-1">FAILED</p>
                            <h2 class="fw-bold m-0 tracking-tight">26</h2>
                        </div>
                    </div>
                </div>

                <!-- Visualization & Table -->
                <div class="row g-4">
                    <div class="col-lg-5 col-xl-4">
                        <div class="glass-card p-4">
                            <h6 class="fw-bold mb-4">Pipeline Health</h6>
                            <div class="chart-wrapper">
                                <canvas id="mainChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7 col-xl-8">
                        <div class="glass-card p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h6 class="fw-bold m-0">Recent Library Activity</h6>
                                <button class="btn btn-sm btn-light px-3 fw-bold rounded-3" onclick="app.navigateTo('videos')">View All</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table align-middle m-0">
                                    <thead>
                                        <tr class="text-muted extra-small text-uppercase">
                                            <th class="border-0 pb-3">Asset Title</th>
                                            <th class="border-0 pb-3">Created</th>
                                            <th class="border-0 pb-3">Status</th>
                                            <th class="border-0 pb-3"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="videoRows">
                                        <!-- Populated via app.js -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW: EMPTY STATE -->
            <section id="view-empty" class="view-section">
                <div class="container d-flex flex-column align-items-center justify-content-center text-center" style="min-height: 55vh;">
                    <div class="animate-float mb-5 position-relative">
                        <div class="rounded-5 bg-white shadow-lg d-flex align-items-center justify-content-center" style="width: 130px; height: 130px;">
                            <i class="fas fa-video-slash fa-4x text-muted opacity-25"></i>
                        </div>
                        <div class="position-absolute top-50 start-50 translate-middle">
                            <div class="pulse-btn rounded-circle" style="width: 150px; height: 150px; border: 2px solid rgba(99,102,241,0.2);"></div>
                        </div>
                    </div>
                    <h2 class="fw-bold mb-2">The Canvas is Empty</h2>
                    <p class="text-muted mb-5 mx-auto" style="max-width: 400px;">Your studio is ready for its first cinematic project. Initiate your journey by creating a video now.</p>
                    <button class="btn btn-primary pulse-btn px-5 py-3 rounded-pill fw-bold shadow-lg" style="background: var(--nexus-indigo);" onclick="app.showToast('Production', 'Starting creation wizard...')">
                        <i class="fas fa-plus me-2"></i> Create Your First Video
                    </button>
                </div>
            </section>

            <!-- VIEW: VIDEO GALLERY -->
            <section id="view-videos" class="view-section">
                <div class="glass-card p-5 text-center">
                    <div class="mb-4">
                        <i class="fas fa-film fa-3x text-indigo" style="color: var(--nexus-indigo)"></i>
                    </div>
                    <h4 class="fw-bold">Asset Gallery</h4>
                    <p class="text-muted mx-auto" style="max-width: 500px;">A comprehensive view of all your video assets, drafts, and archives will be available in this section with advanced filtering.</p>
                    <button class="btn btn-outline-secondary rounded-pill px-4 mt-3" onclick="app.navigateTo('dashboard')">Return to Stats</button>
                </div>
            </section>

        </div>

        <!-- FOOTER -->
        <footer class="nexus-footer">
            <div class="container-fluid">
                <div class="row align-items-center g-3">
                    <div class="col-md-6 text-center text-md-start">
                        <p class="m-0 text-muted extra-small">
                            &copy; 2024 <span class="fw-bold text-dark">Nexus Studio</span>. Built for futuristic creators.
                        </p>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex flex-wrap justify-content-center justify-content-md-end gap-4 extra-small fw-bold">
                            <a href="#" class="text-decoration-none text-muted hover-indigo">PRIVACY POLICY</a>
                            <a href="#" class="text-decoration-none text-muted hover-indigo">TERMS OF SERVICE</a>
                            <a href="#" class="text-decoration-none text-muted hover-indigo">HELP CENTER</a>
                            <div class="d-flex align-items-center gap-1 text-emerald">
                                <i class="fas fa-circle small"></i> <span>V 2.1.0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

    </main>

    <!-- TOAST NOTIFICATION -->
    <div class="position-fixed bottom-0 end-0 p-4" style="z-index: 2000;">
        <div id="nexusToast" class="glass-card p-3 shadow-lg d-flex align-items-center gap-3 opacity-0" style="transition: 0.4s; transform: translateY(20px); min-width: 320px; border-left: 5px solid var(--nexus-indigo);">
            <div class="p-2 bg-primary-subtle rounded-3 text-primary"><i class="fas fa-bolt"></i></div>
            <div>
                <p class="m-0 fw-bold small" id="toastTitle">Success</p>
                <p class="m-0 text-muted extra-small" id="toastDesc">Operation completed.</p>
            </div>
        </div>
    </div>

    <script>
        /**
         * Nexus Pro Admin App Logic
         */
        const app = {
            state: 'populated',
            activeView: 'dashboard',
            chart: null,
            videos: [
                { title: "Quantum Dynamics Reveal", date: "Nov 02, 2023", status: "Uploaded" },
                { title: "Sarah Interview Pt. 2", date: "Oct 30, 2023", status: "Draft" },
                { title: "Astro-Rebrand Teaser", date: "Oct 28, 2023", status: "Uploaded" },
                { title: "Failed Render (Retry Req)", date: "Oct 25, 2023", status: "Failed" },
                { title: "Marketing Q4 Pitch", date: "Oct 21, 2023", status: "Uploaded" }
            ],

            init() {
                this.renderVideos();
                this.initChart();
            },

            // --- NAVIGATION ---
            toggleSidebar() {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            },

            navigateTo(viewId) {
                // Handle Mobile Sidebar Closure
                if (window.innerWidth <= 992) {
                    document.getElementById('sidebar').classList.remove('active');
                    document.getElementById('sidebarOverlay').classList.remove('active');
                }

                // UI Cleanup
                document.querySelectorAll('.view-section').forEach(s => s.classList.remove('active'));
                document.querySelectorAll('.nav-link-nexus').forEach(b => b.classList.remove('active'));
                
                const target = document.getElementById(`view-${viewId}`);
                if (target) {
                    target.classList.add('active');
                    document.getElementById('headerTitle').innerText = viewId.charAt(0).toUpperCase() + viewId.slice(1);
                    // Match Sidebar Button
                    const btns = document.querySelectorAll('.nav-link-nexus');
                    btns.forEach(b => {
                        if (b.innerText.toLowerCase().includes(viewId)) b.classList.add('active');
                    });
                }
                
                if (viewId === 'dashboard') this.initChart();
            },

            toggleState() {
                this.state = (this.state === 'populated') ? 'empty' : 'populated';
                const label = document.getElementById('stateBtnLabel');
                if (this.state === 'empty') {
                    this.navigateTo('empty');
                    label.innerText = "Switch to Live UI";
                    this.showToast('Mode Switched', 'Empty state visualization active.');
                } else {
                    this.navigateTo('dashboard');
                    label.innerText = "Toggle Empty UI";
                    this.showToast('Data Restored', 'Live metrics reloaded.');
                }
            },

            // --- RENDERERS ---
            renderVideos() {
                const container = document.getElementById('videoRows');
                container.innerHTML = this.videos.map(v => `
                    <tr>
                        <td class="py-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-indigo-soft rounded-3 p-2 text-indigo d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; color: var(--nexus-indigo);">
                                    <i class="fas ${v.status === 'Failed' ? 'fa-triangle-exclamation' : 'fa-play'} fa-xs"></i>
                                </div>
                                <span class="fw-bold small">${v.title}</span>
                            </div>
                        </td>
                        <td class="text-muted extra-small">${v.date}</td>
                        <td><span class="st-badge st-${v.status.toLowerCase()}">${v.status}</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light rounded-circle shadow-sm"><i class="fas fa-ellipsis-v"></i></button>
                        </td>
                    </tr>
                `).join('');
            },

            initChart() {
                const canvas = document.getElementById('mainChart');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (this.chart) this.chart.destroy();
                this.chart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Uploaded', 'Draft', 'Failed'],
                        datasets: [{
                            data: [2760, 56, 26],
                            backgroundColor: ['#10b981', '#f59e0b', '#f43f5e'],
                            hoverOffset: 12, borderRadius: 10, spacing: 6, borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false, cutout: '80%',
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 25, font: { weight: '600', size: 11 } } }
                        }
                    }
                });
            },

            showToast(title, desc) {
                const toast = document.getElementById('nexusToast');
                document.getElementById('toastTitle').innerText = title;
                document.getElementById('toastDesc').innerText = desc;
                toast.style.opacity = "1";
                toast.style.transform = "translateY(-10px)";
                setTimeout(() => {
                    toast.style.opacity = "0";
                    toast.style.transform = "translateY(20px)";
                }, 3500);
            }
        };

        window.onload = () => app.init();
    </script>


<script>
function start() {
  fetch('/start-video', {
    method: 'POST',
    headers: {'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute('content')
    },
    
    body: JSON.stringify({
      topic: 'Hard work changes life',
      language: 'hi',
      duration: 60
    })
  });
}
</script>
</body>
</html>