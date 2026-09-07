<?php
/**
 * src/views/footer.php — پاورقی مشترک صفحات
 *
 * متغیر اختیاری قبل از include:
 *   $pageScript  string  جاوااسکریپت اختصاصی صفحه
 */

declare(strict_types=1);
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($pageScript)): ?>
<script><?= $pageScript ?></script>
<?php endif; ?>
</body>
</html>
