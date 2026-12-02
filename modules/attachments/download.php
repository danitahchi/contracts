<?php
$att = attachment_find(q_int('id') ?? 0) ?? not_found('Attachment');
attachment_send($att, false);
