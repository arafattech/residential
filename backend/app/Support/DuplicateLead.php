<?php

namespace App\Support;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * One e-mail address, one enquiry. A visitor (or a script) who sends a public form with an e-mail address that already sent
 * the same kind of enquiry in the last DAYS is refused with a message next to the e-mail field, and nothing is created.
 *
 * "The same kind" is decided by the caller through the query it passes in: a contact form counts only contact leads, a project
 * inquiry only that project's, a job application only that job's. So the same person can still ask about another project or
 * apply for another job. The message does not matter: changing it does not make the enquiry a new one.
 *
 * The e-mail is compared without capitals, and for Gmail also without dots and without a "+tag" (a.b+x@gmail.com is
 * ab@gmail.com), since those all reach the same inbox. A form with no e-mail (the e-mail is optional on some) is compared
 * by phone number instead.
 */
class DuplicateLead
{
    public const DAYS = 30;

    /** Website leads of one kind (contact, project, career, ...) made inside the window; a project inquiry is narrowed to its project. */
    public static function recent(string $type, ?int $projectId = null): Builder
    {
        return Lead::query()
            ->where('type', $type)
            ->where('source', 'website')
            ->where('created_at', '>=', self::since())
            ->when($projectId !== null, fn ($q) => $q->where('project_id', $projectId));
    }

    public static function since(): \DateTimeInterface
    {
        return now()->subDays(self::DAYS);
    }

    /**
     * @param  Builder  $scope  the earlier enquiries it is compared with; any model with `email` and `phone` columns
     * @param  string  $what  finishes "You have already ...", for example "contacted us"
     *
     * @throws ValidationException when the e-mail (or the phone number, if there is no e-mail) is already in $scope
     */
    public static function refuse(Builder $scope, ?string $email, ?string $phone, string $what, string $emailField = 'email', string $phoneField = 'phone'): void
    {
        $email = trim((string) $email);
        $phone = trim((string) $phone);

        if ($email !== '') {
            $used = self::emailUsed($scope, $email);
            $field = $emailField;
            $with = 'email address';
        } elseif ($phone !== '') {
            $used = (clone $scope)->where('phone', $phone)->exists();
            $field = $phoneField;
            $with = 'phone number';
        } else {
            return; // nothing to recognise the visitor by
        }

        if ($used) {
            throw ValidationException::withMessages([$field => ["You have already {$what} with this {$with}. Our team will get back to you soon."]]);
        }
    }

    private static function emailUsed(Builder $scope, string $email): bool
    {
        $key = self::key($email);
        if (! self::isGmail($email)) {
            return (clone $scope)->whereRaw('lower(email) = ?', [mb_strtolower($email)])->exists();
        }

        // Gmail: the dots and the +tag are thrown away, so narrow by the first letter and compare the rest here
        $first = mb_substr(mb_strtolower($email), 0, 1);

        return (clone $scope)
            ->where(fn ($w) => $w->where('email', 'like', $first.'%@gmail.com')->orWhere('email', 'like', $first.'%@googlemail.com'))
            ->pluck('email')
            ->contains(fn ($e) => self::key((string) $e) === $key);
    }

    private static function isGmail(string $email): bool
    {
        return in_array(mb_strtolower(substr(strrchr($email, '@') ?: '', 1)), ['gmail.com', 'googlemail.com'], true);
    }

    /** The address as its mailbox sees it. */
    private static function key(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (! self::isGmail($email)) {
            return $email;
        }
        $local = explode('@', $email, 2)[0];

        return str_replace('.', '', explode('+', $local, 2)[0]).'@gmail.com';
    }
}
