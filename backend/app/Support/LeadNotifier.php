<?php

namespace App\Support;

use App\Models\ContactForm;
use App\Models\Lead;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails the sales / land team when a website form creates a lead. Never blocks the visitor if mail is down. */
class LeadNotifier
{
    public static function notify(Lead $lead, ?ContactForm $form = null, array $lines = []): void
    {
        $settings = Setting::map();
        $to = $form?->notify_email
            ?: ($lead->type === 'landowner' ? ($settings['land_email'] ?? '') : '')
            ?: ($settings['email'] ?? '');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $label = ['contact' => 'Contact form', 'client' => 'Client enquiry', 'landowner' => 'Landowner enquiry', 'project' => 'Project enquiry'][$lead->type] ?? 'Website form';
        $body = "New {$label} on the website\n\n";
        foreach ($lines ?: [['Name', $lead->name], ['Email', $lead->email], ['Phone', $lead->phone], ['Message', $lead->message]] as [$k, $v]) {
            if (filled($v)) {
                $body .= "{$k}: {$v}\n";
            }
        }
        $body .= "\nPage: ".($lead->page_url ?: '-')."\nLead #{$lead->id}\n";

        try {
            Mail::raw($body, function ($m) use ($to, $label, $lead) {
                $m->to($to)->subject("[Website] {$label}: {$lead->name}");
                if (filter_var($lead->email, FILTER_VALIDATE_EMAIL)) {
                    $m->replyTo($lead->email, $lead->name);
                }
            });
        } catch (Throwable $e) {
            report($e);
        }
    }
}
