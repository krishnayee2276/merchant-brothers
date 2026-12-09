<?php
/**
 * Merchant Brothers – Session Bootstrap (Phase 2)
 * Starts session and provides flash-message helpers.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
