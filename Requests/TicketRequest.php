<?php

namespace Amplify\System\Ticket\Requests;

use Amplify\System\Ticket\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class TicketRequest extends FormRequest
{
    public const ATTACHMENT_MIMES = 'jpg,jpeg,png,gif,webp,pdf,doc,docx,txt,rtf,csv,xls,xlsx,ppt,pptx';

    public static function acceptAttribute(): string
    {
        return '.'.str_replace(',', ',.', self::ATTACHMENT_MIMES);
    }

    /**
     * @return array<int, string>
     */
    public static function attachmentItemRules(): array
    {
        return ['file', 'mimes:'.self::ATTACHMENT_MIMES, 'max:10240'];
    }
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // only allow updates if the user is logged in
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->isNewTicket()) {
            return;
        }

        $plain = html_entity_decode(strip_tags((string) $this->input('message', '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(str_replace("\xc2\xa0", ' ', $plain));

        if ($plain === '') {
            $this->merge(['message' => '']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'message' => 'required_without:attachments|nullable|string|min:1',
            'attachments' => 'required_without:message|array',
            'attachments.*' => self::attachmentItemRules(),
        ];

        if ($this->isNewTicket()) {
            $rules['subject'] = 'required|string';
            $rules['departments_name_id'] = 'required';
            $rules['priority'] = 'required|in:'.implode(',', Ticket::PRIORITY);
            $rules['message'] = 'required|string|min:1';
            $rules['attachments'] = 'nullable|array';
        }

        return $rules;
    }

    private function isNewTicket(): bool
    {
        return $this->routeIs('tickets.store', 'frontend.tickets.store');
    }

    /**
     * Get the validation attributes that apply to the request.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            //
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'subject.required' => 'Subject is required.',
            'departments_name_id.required' => 'Department is required.',
            'priority.required' => 'Priority is required.',
            'message.required' => 'Message is required.',
            'attachments.*.mimes' => 'Attach an image, PDF, Word, Excel, PowerPoint, CSV, or text file.',
        ];
    }
}
