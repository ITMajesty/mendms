<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Majesty GWM - API Documentation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap');
        
        body { 
            font-family: 'Inter', sans-serif; 
            margin: 0;
            overflow: hidden;
            background-color: #0f172a;
            /* macOS styled blurred abstract background */
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(167, 139, 250, 0.25), transparent 25%),
                radial-gradient(circle at 85% 30%, rgba(52, 211, 153, 0.2), transparent 25%),
                radial-gradient(circle at 50% 80%, rgba(56, 189, 248, 0.15), transparent 30%);
            background-size: cover;
            color: #f8fafc; 
        }
        
        .mono { font-family: 'JetBrains Mono', monospace; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Mac Window Glassmorphism */
        .mac-window {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255,255,255,0.05) inset;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Methods */
        .method-GET { color: #38bdf8; background: rgba(56, 189, 248, 0.15); border: 1px solid rgba(56, 189, 248, 0.2); }
        .method-POST { color: #34d399; background: rgba(52, 211, 153, 0.15); border: 1px solid rgba(52, 211, 153, 0.2); }
        .method-PUT { color: #fbbf24; background: rgba(251, 191, 36, 0.15); border: 1px solid rgba(251, 191, 36, 0.2); }
        .method-DELETE { color: #f87171; background: rgba(248, 113, 113, 0.15); border: 1px solid rgba(248, 113, 113, 0.2); }

        /* JSON Syntax */
        .json-key { color: #38bdf8; }
        .json-string { color: #a3e635; }
        .json-number { color: #f87171; }
        .json-boolean { color: #c084fc; }
        
        pre { 
            background: rgba(0, 0, 0, 0.3); 
            border: 1px solid rgba(255, 255, 255, 0.05); 
            padding: 1.25rem; 
            border-radius: 0.75rem; 
            overflow-x: auto;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }

        .traffic-light {
            width: 12px; height: 12px; border-radius: 50%; display: inline-block;
        }
    </style>
</head>
<body class="h-screen w-screen p-4 md:p-8 flex items-center justify-center selection:bg-emerald-500 selection:text-white">

    <!-- Mac Window Container -->
    <div class="mac-window w-full h-full max-w-7xl max-h-[900px] rounded-2xl flex flex-col overflow-hidden relative">
        
        <!-- Mac Title Bar -->
        <div class="h-12 w-full flex items-center px-4 border-b border-white/5 relative bg-white/5">
            <div class="flex gap-2 z-10">
                <div class="traffic-light bg-red-500 border border-red-600/50"></div>
                <div class="traffic-light bg-amber-500 border border-amber-600/50"></div>
                <div class="traffic-light bg-emerald-500 border border-emerald-600/50"></div>
            </div>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <span class="text-xs font-medium text-slate-400">Majesty GWM — API Reference</span>
            </div>
        </div>

        <div id="loader" class="absolute inset-0 flex flex-col items-center justify-center z-50 bg-slate-900/50 backdrop-blur-md transition-opacity duration-300">
            <svg class="animate-spin h-8 w-8 text-emerald-500 mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <div class="text-sm text-slate-300">Loading API Schema...</div>
        </div>

        <!-- App Layout -->
        <div class="flex flex-1 overflow-hidden" id="app" style="opacity: 0;">
            
            <!-- Sidebar -->
            <aside class="w-72 border-r border-white/5 flex flex-col h-full bg-white/[0.02]">
                <div class="flex-1 overflow-y-auto scrollbar-hide py-6" id="sidebar-nav">
                    <!-- Navigation generated here -->
                </div>
            </aside>

            <!-- Main Content -->
            <main class="flex-1 h-full overflow-y-auto relative p-8 md:p-12">
                <div class="max-w-3xl mx-auto" id="content-pane">
                    <!-- Content generated here -->
                </div>
            </main>
        </div>
    </div>

<script>
let apiSchema = null;
let activeEndpoint = null;

// Fetch schema
fetch('/api-schema.json')
    .then(res => res.json())
    .then(data => {
        apiSchema = data;
        if (apiSchema.groups.length > 0 && apiSchema.groups[0].endpoints.length > 0) {
            activeEndpoint = apiSchema.groups[0].endpoints[0];
            document.getElementById('loader').style.opacity = '0';
            setTimeout(() => {
                document.getElementById('loader').style.display = 'none';
                document.getElementById('app').style.opacity = '1';
                document.getElementById('app').style.transition = 'opacity 0.4s ease';
                renderSidebar();
                renderContent();
            }, 300);
        }
    })
    .catch(err => {
        document.getElementById('loader').innerHTML = `<div class="text-red-400">Failed to load API Schema.</div>`;
    });

function renderSidebar() {
    const nav = document.getElementById('sidebar-nav');
    let html = '';
    
    apiSchema.groups.forEach((group, gIdx) => {
        html += `<div class="mb-8 px-4">
            <h3 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.15em] mb-3 px-2">${group.name}</h3>
            <ul class="space-y-1">`;
        
        group.endpoints.forEach((ep, eIdx) => {
            const isActive = activeEndpoint && activeEndpoint.name === ep.name;
            const methodClass = `method-${ep.method}`;
            
            html += `
                <li>
                    <button onclick="selectEndpoint(${gIdx}, ${eIdx})" 
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-3 transition-all duration-200 ${isActive ? 'bg-white/10 shadow-sm' : 'hover:bg-white/5'}">
                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded ${methodClass}">${ep.method}</span>
                        <span class="text-sm font-medium ${isActive ? 'text-white' : 'text-slate-400'} truncate">${ep.name}</span>
                    </button>
                </li>`;
        });
        
        html += `</ul></div>`;
    });
    nav.innerHTML = html;
}

function syntaxHighlight(json) {
    if (typeof json != 'string') {
         json = JSON.stringify(json, undefined, 2);
    }
    json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
        let cls = 'json-number';
        if (/^"/.test(match)) {
            if (/:$/.test(match)) cls = 'json-key';
            else cls = 'json-string';
        } else if (/true|false/.test(match)) {
            cls = 'json-boolean';
        } else if (/null/.test(match)) {
            cls = 'json-boolean';
        }
        return '<span class="' + cls + '">' + match + '</span>';
    });
}

function selectEndpoint(gIdx, eIdx) {
    activeEndpoint = apiSchema.groups[gIdx].endpoints[eIdx];
    renderSidebar();
    
    // Add subtle fade in animation when switching
    const pane = document.getElementById('content-pane');
    pane.style.opacity = '0';
    pane.style.transform = 'translateY(10px)';
    
    setTimeout(() => {
        renderContent();
        pane.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        pane.style.opacity = '1';
        pane.style.transform = 'translateY(0)';
    }, 150);
}

function renderContent() {
    const pane = document.getElementById('content-pane');
    if (!activeEndpoint) return;
    
    const isPublic = !activeEndpoint.auth;
    const authBadge = isPublic 
        ? `<span class="bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 px-2 py-1 rounded-md text-[11px] font-semibold tracking-wide">PUBLIC</span>`
        : `<span class="bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2 py-1 rounded-md text-[11px] font-semibold tracking-wide flex items-center gap-1">
             <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
             BEARER TOKEN
           </span>`;

    let html = `
        <div class="mb-10">
            <h1 class="text-3xl font-bold text-white mb-3 tracking-tight">${activeEndpoint.name}</h1>
            <p class="text-slate-400 text-sm leading-relaxed">${activeEndpoint.desc}</p>
        </div>

        <div class="glass-panel flex flex-col md:flex-row md:items-center gap-4 mb-10 p-5 rounded-2xl">
            <span class="text-[11px] font-bold px-3 py-1 rounded-md method-${activeEndpoint.method}">${activeEndpoint.method}</span>
            <code class="text-slate-200 mono text-sm flex-1">${activeEndpoint.path}</code>
            ${authBadge}
        </div>
    `;

    // Request Body
    if (activeEndpoint.body) {
        html += `
            <div class="mb-12">
                <h3 class="text-sm font-semibold text-slate-300 mb-4 flex items-center gap-2 uppercase tracking-wider">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                    Request Body
                </h3>
                <pre class="text-[13px] leading-relaxed mono">${syntaxHighlight(activeEndpoint.body)}</pre>
            </div>
        `;
    }

    // Responses
    if (activeEndpoint.responses && activeEndpoint.responses.length > 0) {
        html += `
            <div>
                <h3 class="text-sm font-semibold text-slate-300 mb-4 flex items-center gap-2 uppercase tracking-wider">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Responses
                </h3>
                <div class="space-y-6">
        `;

        activeEndpoint.responses.forEach(res => {
            const isSuccess = res.code >= 200 && res.code < 300;
            const color = isSuccess ? 'text-emerald-400' : (res.code >= 400 ? 'text-red-400' : 'text-blue-400');
            const bgBadge = isSuccess ? 'bg-emerald-500/10 border-emerald-500/20' : (res.code >= 400 ? 'bg-red-500/10 border-red-500/20' : 'bg-blue-500/10 border-blue-500/20');
            
            html += `
                <div class="glass-panel p-5 rounded-2xl">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="${color} ${bgBadge} border font-mono font-bold text-[11px] px-2 py-1 rounded-md tracking-wider">HTTP ${res.code}</div>
                        <div class="text-slate-400 text-sm font-medium">application/json</div>
                    </div>
                    <pre class="text-[13px] leading-relaxed mono !bg-black/20 !shadow-none !border-white/5">${syntaxHighlight(res.data)}</pre>
                </div>
            `;
        });

        html += `</div></div>`;
    }
    
    pane.innerHTML = html;
}
</script>
</body>
</html>
