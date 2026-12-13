<?php
/**
 * File: config/deploy_secret.php
 * Deskripsi: Secret token untuk webhook auto-deploy
 *
 * Cara penggunaan:
 * 1. Salin file ini menjadi config/deploy_secret.php
 * 2. Ganti nilai token dengan string acak yang panjang dan rahasia
 * 3. Gunakan nilai yang sama di GitHub Secret bernama DEPLOY_TOKEN
 */

define('DEPLOY_SECRET_TOKEN', 'ganti-dengan-token-acak-yang-panjang-dan-rahasia');
