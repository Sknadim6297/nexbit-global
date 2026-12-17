<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\MemberProfile;
use App\Models\MemberProfileModel;
use CodeIgniter\Shield\Models\UserModel;
use Config\Platform;

class SponsorValidator
{
    public const REASON_NOT_FOUND = 'not_found';
    public const REASON_INACTIVE  = 'inactive';
    public const REASON_SELF      = 'self';
    public const REASON_OK        = 'ok';

    public function __construct(
        private readonly MemberProfileModel $profiles = new MemberProfileModel(),
        private readonly UserModel $users = new UserModel(),
        private readonly ?Platform $config = null
    ) {
    }

    /**
     * @return array{valid: bool, reason: string, profile: ?MemberProfile, message: string}
     */
    public function validate(string $sponsorId, ?string $excludeMemberId = null): array
    {
        $sponsorId = trim($sponsorId);
        $excludeMemberId = $excludeMemberId !== null ? strtoupper(trim($excludeMemberId)) : null;

        if ($sponsorId === '') {
            return [
                'valid'   => false,
                'reason'  => self::REASON_NOT_FOUND,
                'profile' => null,
                'message' => 'Sponsor ID is required.',
            ];
        }

        if ($excludeMemberId !== null && strtoupper($sponsorId) === $excludeMemberId) {
            return [
                'valid'   => false,
                'reason'  => self::REASON_SELF,
                'profile' => null,
                'message' => 'A member cannot sponsor themselves.',
            ];
        }

        $profile = $this->profiles->findByMemberId($sponsorId);

        if ($profile === null) {
            return [
                'valid'   => false,
                'reason'  => self::REASON_NOT_FOUND,
                'profile' => null,
                'message' => 'Sponsor ID was not found.',
            ];
        }

        // Business activation is intentionally not an eligibility condition. Shield
        // account activation is: an unverified/disabled account must not gain
        // registration privileges through the sponsor lookup or registration path.
        $user = $this->users->findById((int) $profile->user_id);
        if ($user === null || (int) $user->active !== 1 || ! $user->inGroup('member', 'admin')) {
            return [
                'valid'   => false,
                'reason'  => self::REASON_INACTIVE,
                'profile' => $profile,
                'message' => 'Sponsor account is not eligible to sponsor registrations.',
            ];
        }

        $config = $this->config ?? config('Platform');

        // Root sponsor is always eligible regardless of other rules.
        if ($profile->is_root_sponsor || $profile->member_id === $config->rootSponsorId) {
            return [
                'valid'   => true,
                'reason'  => self::REASON_OK,
                'profile' => $profile,
                'message' => 'Sponsor validated.',
            ];
        }

        return [
            'valid'   => true,
            'reason'  => self::REASON_OK,
            'profile' => $profile,
            'message' => 'Sponsor validated.',
        ];
    }
}
