<?php
namespace App\User\Models\Communication;

class MeetingModel implements \JsonSerializable
{
    private ?int    $id;
    private ?string $title;
    private ?string $meeting_date;
    private ?string $meeting_time;
    private ?string $type;
    private ?string $agenda;
    private ?string $external_link;
    private ?int    $duration_minutes;
    private ?string $status;
    private ?int    $id_shop;
    private ?string $shop_name;
    private ?string $created_at;
    private ?string $location_street;
    private ?string $location_number;
    private ?string $location_zip;
    private ?string $location_city;
    private ?string $location_comment = null;
    private array   $participants     = [];

    public function __construct(array $data = [])
    {
        $this->id               = isset($data['id'])               ? (int)$data['id']               : null;
        $this->title            = $data['title']            ?? null;
        $this->meeting_date     = $data['meeting_date']     ?? null;
        $this->meeting_time     = $data['meeting_time']     ?? null;
        $this->type             = $data['type']             ?? null;
        $this->agenda           = $data['agenda']           ?? null;
        $this->external_link    = $data['external_link']    ?? null;
        $this->duration_minutes = isset($data['duration_minutes']) ? (int)$data['duration_minutes'] : null;
        $this->status           = $data['status']           ?? 'active';
        $this->id_shop          = isset($data['id_shop'])   ? (int)$data['id_shop']   : null;
        $this->shop_name        = $data['shop_name']        ?? null;
        $this->created_at       = $data['created_at']       ?? null;
        $this->location_street  = $data['location_street']  ?? null;
        $this->location_number  = $data['location_number']  ?? null;
        $this->location_zip     = $data['location_zip']     ?? null;
        $this->location_city    = $data['location_city']    ?? null;
        $this->location_comment = $data['location_comment'] ?? null;
        $this->participants     = is_array($data['participants'] ?? null) ? $data['participants'] : [];
    }

    public function jsonSerialize(): array { return get_object_vars($this); }

    public function getId(): ?int             { return $this->id; }
    public function getTitle(): ?string       { return $this->title; }
    public function getMeetingDate(): ?string { return $this->meeting_date; }
    public function getMeetingTime(): ?string { return $this->meeting_time; }
    public function getType(): ?string        { return $this->type; }
    public function getAgenda(): ?string      { return $this->agenda; }
    public function getExternalLink(): ?string { return $this->external_link; }
    public function getDurationMinutes(): ?int { return $this->duration_minutes; }
    public function getStatus(): ?string      { return $this->status; }
    public function getIdShop(): ?int         { return $this->id_shop; }
    public function getShopName(): ?string    { return $this->shop_name; }
    public function isActive(): bool          { return $this->status === 'active'; }
    public function isCancelled(): bool       { return $this->status === 'cancelled'; }
    public function isGroup(): bool           { return $this->type === 'group'; }
    public function isIndividual(): bool      { return $this->type === 'individual'; }
    public function getLocationStreet(): ?string  { return $this->location_street; }
    public function getLocationNumber(): ?string  { return $this->location_number; }
    public function getLocationZip(): ?string     { return $this->location_zip; }
    public function getLocationCity(): ?string    { return $this->location_city; }
    public function getLocationComment(): ?string { return $this->location_comment; }
    public function getParticipants(): array       { return $this->participants; }

    public function getConsultants(): array
    {
        return array_values(array_filter($this->participants, fn($p) => ($p['participant_type'] ?? '') === 'CONSULTANT'));
    }

    public function getOwners(): array
    {
        return array_values(array_filter($this->participants, fn($p) => ($p['participant_type'] ?? '') === 'OWNER'));
    }

    public function getFormattedLocation(): ?string
    {
        $parts = array_filter([
            trim(($this->location_street ?? '') . ' ' . ($this->location_number ?? '')),
            trim(($this->location_zip ?? '') . ' ' . ($this->location_city ?? '')),
        ]);
        return $parts ? implode(', ', $parts) : null;
    }

    /**
     * Generuje link „Dodaj do Google Calendar".
     */
    public function getGoogleCalendarLink(): ?string
    {
        if (empty($this->meeting_date) || empty($this->meeting_time)) {
            return null;
        }
        $dtStart = str_replace('-', '', $this->meeting_date)
            . 'T' . str_replace(':', '', substr($this->meeting_time, 0, 5)) . '00';

        $durationSec = ($this->duration_minutes ?? 60) * 60;
        $endTs = strtotime($this->meeting_date . ' ' . $this->meeting_time) + $durationSec;
        $dtEnd = date('Ymd', $endTs) . 'T' . date('His', $endTs);

        return 'https://www.google.com/calendar/render?' . http_build_query([
            'action'   => 'TEMPLATE',
            'text'     => $this->title ?? 'Spotkanie',
            'dates'    => $dtStart . '/' . $dtEnd,
            'details'  => $this->agenda ?? '',
            'location' => $this->getFormattedLocation() ?? '',
        ]);
    }

    /**
     * Zwraca datę i godzinę jako DateTime lub null.
     */
    public function getDatetime(): ?\DateTime
    {
        if (!$this->meeting_date || !$this->meeting_time) return null;
        try {
            return new \DateTime($this->meeting_date . ' ' . $this->meeting_time);
        } catch (\Exception) {
            return null;
        }
    }

    public function isUpcoming(): bool
    {
        $dt = $this->getDatetime();
        return $dt !== null && $dt >= new \DateTime();
    }

    /** Month and weekday names in the language of the shop. */
    private function dateName(string $list, string $format, int $offset = 0): string
    {
        if (!$this->meeting_date) return '';
        return explode(',', panelMessage($list))[(int)date($format, strtotime($this->meeting_date)) - $offset] ?? '';
    }

    public function getMonthShort(): string
    {
        return $this->dateName('months_short', 'n', 1);
    }

    public function getMonthFull(): string
    {
        return $this->dateName('months_full', 'n', 1);
    }

    /**
     * Liczba dni do spotkania (0 = dzisiaj, ujemna = przeszłość).
     */
    public function getDaysUntil(): ?int
    {
        if (!$this->meeting_date) return null;
        $today   = new \DateTime('today');
        $meeting = new \DateTime($this->meeting_date);
        $diff    = (int)$today->diff($meeting)->days;
        return $meeting >= $today ? $diff : -$diff;
    }

    public function getDayOfWeek(): string
    {
        return $this->dateName('weekdays', 'w');
    }
}
