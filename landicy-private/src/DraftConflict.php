<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
/** A draft changed after an editor loaded its concurrency tokens. */
final class DraftConflict extends \RuntimeException {}
