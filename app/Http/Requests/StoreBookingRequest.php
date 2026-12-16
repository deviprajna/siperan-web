<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canSubmitBooking() ?? false;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['nullable', 'integer'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'event_name' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'min:10'],
            'participants' => ['nullable', 'integer', 'min:1'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['nullable', 'integer', 'min:0'],
            'letter_file' => [
                'required',
                'file',
                'mimes:'.implode(',', config('siperan.letter.mimes')),
                'max:'.config('siperan.letter.max_kb'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'purpose.min' => 'Tujuan kegiatan harus dijelaskan dengan jelas (minimal 10 karakter).',
            'letter_file.required' => 'Surat permohonan wajib diunggah.',
            'letter_file.max' => 'Ukuran surat maksimal '.(config('siperan.letter.max_kb') / 1024).' MB.',
            'letter_file.mimes' => 'Surat harus berformat '.implode(', ', config('siperan.letter.mimes')).'.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $tz = config('siperan.timezone');
                $date = Carbon::createFromFormat('Y-m-d', $this->booking_date, $tz)->startOfDay();
                $today = Carbon::now($tz)->startOfDay();

                if ($today->diffInDays($date, false) < config('siperan.min_days_before')) {
                    $validator->errors()->add(
                        'booking_date',
                        'Pengajuan minimal '.config('siperan.min_days_before').' hari sebelum tanggal pemakaian (H-'.config('siperan.min_days_before').').'
                    );
                }

                $open = config('siperan.operating_hours.start');
                $close = config('siperan.operating_hours.end');

                if ($this->start_time < $open || $this->end_time > $close) {
                    $validator->errors()->add('start_time', "Jam peminjaman harus dalam jam operasional $open - $close WIB.");
                }

                $minutes = Carbon::createFromFormat('H:i', $this->start_time)
                    ->diffInMinutes(Carbon::createFromFormat('H:i', $this->end_time));

                if ($minutes > config('siperan.max_duration_hours') * 60) {
                    $validator->errors()->add('end_time', 'Durasi maksimal '.config('siperan.max_duration_hours').' jam per pengajuan.');
                }

                if ($this->filled('organization_id')) {
                    $allowed = $this->user()->organizationsForBooking()->pluck('id')->all();

                    if (! in_array((int) $this->organization_id, $allowed, true)) {
                        $validator->errors()->add('organization_id', 'Anda tidak berhak mengajukan atas nama organisasi ini.');
                    }
                }
            },
        ];
    }
}