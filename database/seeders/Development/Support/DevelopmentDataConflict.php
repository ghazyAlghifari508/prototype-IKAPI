<?php

namespace Database\Seeders\Development\Support;

use RuntimeException;

/**
 * Raised when a stable development identifier already belongs to a record that
 * does not match the seeded scenario identity. The seeder stops before it
 * silently adopts somebody else's record.
 */
class DevelopmentDataConflict extends RuntimeException {}
