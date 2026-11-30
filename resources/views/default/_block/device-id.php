<?php if (\App\Controllers\DeviceController::index()) : ?>
  <script src="/assets/js/device/fingerprint.js"></script>
  <script nonce="<?= config('main', 'nonce'); ?>">
    (async function () {
      try {
        const fp = await FingerprintJS.load();
        const { visitorId } = await fp.get();
        fetch("/device", {
            method: "POST",
            body: "id=" + encodeURIComponent(visitorId),
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded'
            }
          });
      } catch (e) {
        // fingerprint is unavailable
      }
    })();
  </script>
<?php endif; ?>