<?php

namespace App\Hours;

/**
 * What a slot that has ended means for the extension hours of its tutor.
 */
enum SlotState: string
{
    /** It had a lesson. */
    case Given = 'given';

    /** Nobody used it, and the tutor was available. */
    case Unused = 'unused';

    /** The tutor cancelled its last lesson, or someone cancelled that lesson after it started. */
    case Cancelled = 'cancelled';
}
