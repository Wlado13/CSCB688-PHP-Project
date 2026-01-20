<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
session_destroy();
session_start();
flash_set('ok', 'Излезе от профила си.');
redirect('/index.php');
