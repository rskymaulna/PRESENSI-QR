/* Service Worker SIAP QR — Menerima Web Push Notification di latar belakang (HP/Desktop) */

self.addEventListener('install', function(event) {
  self.skipWaiting();
});

self.addEventListener('activate', function(event) {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function(event) {
  let data = {
    title: 'SIAP QR — Notifikasi Kehadiran',
    body: 'Ada info kehadiran siswa baru.',
    url: 'views/orang_tua/dashboard.php',
    tag: 'siapqr-notif'
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      data = Object.assign(data, parsed);
    } catch (e) {
      data.body = event.data.text() || data.body;
    }
  }

  const iconUrl = new URL('assets/img/siswa/default.png', self.registration.scope).href;
  const options = {
    body: data.body,
    icon: iconUrl,
    badge: iconUrl,
    tag: data.tag || ('siapqr-' + Date.now()),
    renotify: true,
    silent: false,
    vibrate: [200, 100, 200],
    data: {
      url: data.url || 'views/orang_tua/dashboard.php'
    }
  };

  event.waitUntil(
    self.registration.showNotification(data.title, options)
  );
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  const targetRel = (event.notification.data && event.notification.data.url) || 'views/orang_tua/dashboard.php';
  const targetUrl = new URL(targetRel, self.registration.scope).href;

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        if (client.url.indexOf(self.registration.scope) === 0 && 'focus' in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
    })
  );
});
