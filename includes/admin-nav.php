<?php $halAdmin = basename($_SERVER['PHP_SELF']); ?>
<div class="subnav">
  <a href="admin.php"<?= $halAdmin === 'admin.php' ? ' class="aktif" aria-current="page"' : '' ?>>Pelanggan</a>
  <a href="admin-booking.php"<?= $halAdmin === 'admin-booking.php' ? ' class="aktif" aria-current="page"' : '' ?>>Booking</a>
  <a href="admin-log.php"<?= $halAdmin === 'admin-log.php' ? ' class="aktif" aria-current="page"' : '' ?>>Event log</a>
</div>
