// Service Worker Registration & PWA Setup

async function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        try {
            const registration = await navigator.serviceWorker.register('/js/service-worker.js', {
                scope: '/'
            });
            
            console.log('[PWA] Service Worker registered successfully:', registration.scope);
            
            // Check for updates
            registration.addEventListener('updatefound', () => {
                const newWorker = registration.installing;
                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'activated') {
                        console.log('[PWA] New content available; please refresh.');
                        showUpdateNotification();
                    }
                });
            });
            
            return registration;
        } catch (error) {
            console.error('[PWA] Service Worker registration failed:', error);
            return null;
        }
    }
    
    return null;
}

function showUpdateNotification() {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('UNCP Room - Update Tersedia', {
            body: 'Versi baru aplikasi siap digunakan. Klik untuk refresh.',
            icon: '/images/icons/icon-192x192.png'
        });
    }
}

let deferredPrompt;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    updateInstallUI(true);
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    updateInstallUI(false);
    console.log('[PWA] App installed successfully');
});

function updateInstallUI(showInstallButton) {
    const installBtn = document.getElementById('pwa-install-btn');
    if (installBtn) {
        installBtn.style.display = showInstallButton ? 'inline-flex' : 'none';
    }
}

// Online/Offline indicator
function updateOnlineStatus() {
    const statusEl = document.getElementById('online-status');
    if (statusEl) {
        if (navigator.onLine) {
            statusEl.innerHTML = '<span class="flex items-center gap-1 text-green-600"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg> Online</span>';
        } else {
            statusEl.innerHTML = '<span class="flex items-center gap-1 text-yellow-600"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11.707 4.293a1 1 0 00-1.414 0L9 10.414V11h1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5a1 1 0 011-1h5.414l2.293-2.293a1 1 0 011.414 1.414l-1.414 1.414z" clip-rule="evenodd"/></svg> Offline</span>';
        }
    }
}

window.addEventListener('online', updateOnlineStatus);
window.addEventListener('offline', updateOnlineStatus);

// Initialize
document.addEventListener('DOMContentLoaded', async () => {
    await registerServiceWorker();
    updateOnlineStatus();
});

// Expose for global use
window.pwa = {
    register: registerServiceWorker,
    get isInstalled() {
        return window.matchMedia('(display-mode: standalone)').matches;
    }
};
