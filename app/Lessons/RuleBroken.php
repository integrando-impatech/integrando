<?php

namespace App\Lessons;

use DomainException;

/**
 * A rule refuses what a person asked for. The message tells the person why, in Portuguese.
 */
class RuleBroken extends DomainException {}
