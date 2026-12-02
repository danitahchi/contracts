<?php
$att = attachment_find(q_int('id') ?? 0) ?? not_found('Attachment');
if (!$att['previewable']) {
    throw new HttpException(400, 'This file type cannot be previewed. Download it instead.');
}
attachment_send($att, true);
