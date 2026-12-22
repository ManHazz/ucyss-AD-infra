<h1>Ticket #<?= e($ticket['id']) ?></h1>
<p><?= nl2br(e($ticket['message'])) ?></p>
<?php if ($ticket['attachment']): ?>
    <h2>Attachment</h2>
    <div class="attachment-preview">
        <?php
            $path = UPLOAD_DIR . '/' . $ticket['attachment'];
            if (str_ends_with($ticket['attachment'], '.txt') && is_file($path)) {
                // small text attachments are shown inline instead of a download link
                include $path;
            } elseif (is_file($path)) {
                echo '<img src="/uploads/' . e($ticket['attachment']) . '" alt="attachment">';
            }
        ?>
    </div>
<?php endif ?>
