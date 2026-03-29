// PWA Service Worker Registration
document.addEventListener('DOMContentLoaded', function() {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js')
                .then(function(registration) {
                    console.log('SW registered:', registration.scope);
                    
                    registration.addEventListener('updatefound', function() {
                        const newWorker = registration.installing;
                        newWorker.addEventListener('statechange', function() {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                showUpdateNotification();
                            }
                        });
                    });
                })
                .catch(function(error) {
                    console.log('SW registration failed:', error);
                });
        });
        
        let refreshing = false;
        navigator.serviceWorker.addEventListener('controllerchange', function() {
            if (!refreshing) {
                refreshing = true;
                window.location.reload();
            }
        });
    }
    
    if ('BeforeInstallPromptEvent' in window) {
        let deferredPrompt;
        
        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            deferredPrompt = e;
            
            setTimeout(function() {
                if (deferredPrompt) {
                    showInstallPrompt(deferredPrompt);
                }
            }, 3000);
        });
        
        window.addEventListener('appinstalled', function() {
            deferredPrompt = null;
            hideInstallPrompt();
            showInstallSuccess();
        });
    }
    
    if ('getInstalledRelatedApps' in navigator) {
        checkInstalledApps();
    }
});

function showUpdateNotification() {
    const notification = document.createElement('div');
    notification.id = 'pwa-update-notification';
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        background: linear-gradient(135deg, #dc2626, #991b1b);
        color: white;
        padding: 15px 25px;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 15px;
        font-family: 'Inter', sans-serif;
        animation: slideUp 0.3s ease;
    `;
    notification.innerHTML = `
        <i class="fas fa-sync-alt" style="font-size: 1.5rem;"></i>
        <div>
            <strong>A new version is available!</strong>
            <div style="font-size: 0.85rem; opacity: 0.9;">Click to update the app</div>
        </div>
        <button onclick="updateApp()" style="
            background: white;
            color: #dc2626;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        ">Update</button>
        <button onclick="dismissUpdate()" style="
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
        ">Later</button>
    `;
    document.body.appendChild(notification);
    
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideUp {
            from { transform: translateX(-50%) translateY(100px); opacity: 0; }
            to { transform: translateX(-50%) translateY(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

function updateApp() {
    window.location.reload();
}

function dismissUpdate() {
    const notification = document.getElementById('pwa-update-notification');
    if (notification) {
        notification.remove();
    }
}

function showInstallPrompt(deferredPrompt) {
    const notification = document.createElement('div');
    notification.id = 'pwa-install-notification';
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: white;
        color: #1f2937;
        padding: 20px;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        z-index: 10000;
        max-width: 320px;
        font-family: 'Inter', sans-serif;
        animation: slideIn 0.3s ease;
    `;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
            <img src="/assets/images/logo.jpg" style="width: 50px; height: 50px; border-radius: 10px;">
            <div>
                <strong>Install App</strong>
                <div style="font-size: 0.85rem; color: #6b7280;">Add to home screen</div>
            </div>
        </div>
        <div style="display: flex; gap: 10px;">
            <button onclick="installApp()" style="
                flex: 1;
                background: linear-gradient(135deg, #dc2626, #991b1b);
                color: white;
                border: none;
                padding: 12px;
                border-radius: 8px;
                cursor: pointer;
                font-weight: 600;
            ">Install</button>
            <button onclick="hideInstallPrompt()" style="
                flex: 1;
                background: #f3f4f6;
                color: #6b7280;
                border: none;
                padding: 12px;
                border-radius: 8px;
                cursor: pointer;
            ">Not Now</button>
        </div>
    `;
    document.body.appendChild(notification);
    
    window.pwaDeferredPrompt = deferredPrompt;
    
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

async function installApp() {
    if (window.pwaDeferredPrompt) {
        window.pwaDeferredPrompt.prompt();
        const { outcome } = await window.pwaDeferredPrompt.userChoice;
        window.pwaDeferredPrompt = null;
        hideInstallPrompt();
    }
}

function hideInstallPrompt() {
    const notification = document.getElementById('pwa-install-notification');
    if (notification) {
        notification.remove();
    }
}

function showInstallSuccess() {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        color: #1f2937;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        z-index: 10000;
        text-align: center;
        font-family: 'Inter', sans-serif;
        animation: popIn 0.3s ease;
    `;
    notification.innerHTML = `
        <div style="font-size: 4rem; margin-bottom: 20px;">🎉</div>
        <h3 style="margin-bottom: 10px;">App Installed!</h3>
        <p style="color: #6b7280; margin-bottom: 20px;">Thank you for installing Oromia Science Cafe Library</p>
        <button onclick="this.parentElement.remove()" style="
            background: linear-gradient(135deg, #dc2626, #991b1b);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        ">Get Started</button>
    `;
    document.body.appendChild(notification);
    
    const style = document.createElement('style');
    style.textContent = `
        @keyframes popIn {
            from { transform: translate(-50%, -50%) scale(0.5); opacity: 0; }
            to { transform: translate(-50%, -50%) scale(1); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    
    setTimeout(function() {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

async function checkInstalledApps() {
    try {
        const relatedApps = await navigator.getInstalledRelatedApps();
        if (relatedApps.length > 0) {
            console.log('App is installed:', relatedApps);
        }
    } catch (err) {
        console.log('Could not check installed apps');
    }
}

// Online/Offline status
function updateOnlineStatus() {
    const status = navigator.onLine ? 'online' : 'offline';
    console.log('Network status:', status);
    
    if (!navigator.onLine) {
        showOfflineMessage();
    } else {
        hideOfflineMessage();
    }
}

window.addEventListener('online', updateOnlineStatus);
window.addEventListener('offline', updateOnlineStatus);

function showOfflineMessage() {
    if (document.getElementById('offline-notification')) return;
    
    const notification = document.createElement('div');
    notification.id = 'offline-notification';
    notification.style.cssText = `
        position: fixed;
        top: 70px;
        left: 50%;
        transform: translateX(-50%);
        background: #1f2937;
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        z-index: 10001;
        font-family: 'Inter', sans-serif;
        display: flex;
        align-items: center;
        gap: 10px;
    `;
    notification.innerHTML = `
        <i class="fas fa-wifi-slash"></i>
        <span>You're offline. Some features may not work.</span>
    `;
    document.body.appendChild(notification);
}

function hideOfflineMessage() {
    const notification = document.getElementById('offline-notification');
    if (notification) {
        notification.remove();
    }
}
