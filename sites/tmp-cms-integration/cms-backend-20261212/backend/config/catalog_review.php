<?php

return [
    'source_hosts' => array_filter(array_map('trim', explode(',', env('CATALOG_REVIEW_HOSTS', 'mayxaydunghoangphuc.vn,www.mayxaydunghoangphuc.vn,tongkhomayxaydung.vn,mayxaydungntk.com,thietbixaydungnhapkhau.vn')))),
];
