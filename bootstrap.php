<?php
session_start();
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
db(); // make sure the database + schema exist on every request
