<?php
namespace App\User\Models\Consultant;

/**
 * Model reprezentujący konsultanta w kontekście widoku cases.
 * Prezentuje dane członka zespołu konsultantów: imię/nazwisko, stanowisko,
 * obszary odpowiedzialności oraz opcjonalne obowiązki.
 */
class ConsultantModel implements \JsonSerializable
{
    private int    $membershipId;
    private string $firstName;
    private string $lastName;
    private ?string $email;
    private ?string $phone;
    private ?string $positionName;
    private ?string $levelName;
    /** @var array<array{key: string, label: string, description: ?string, duties: array<string>}> */
    private array $areas;

    public function __construct(array $data = [])
    {
        $this->membershipId = (int)($data['membership_id'] ?? 0);
        $this->firstName    = $data['first_name']   ?? '';
        $this->lastName     = $data['last_name']    ?? '';
        $this->email        = $data['email']        ?? null;
        $this->phone        = $data['phone']        ?? null;
        $this->positionName = $data['position_name'] ?? null;
        $this->levelName    = $data['level_name']    ?? null;
        $this->areas        = is_array($data['areas'] ?? null) ? $data['areas'] : [];
    }

    public function getMembershipId(): int    { return $this->membershipId; }
    public function getFirstName(): string    { return $this->firstName; }
    public function getLastName(): string     { return $this->lastName; }
    public function getFullName(): string     { return trim("{$this->firstName} {$this->lastName}"); }
    public function getEmail(): ?string       { return $this->email; }
    public function getPhone(): ?string       { return $this->phone; }
    public function getPositionName(): ?string { return $this->positionName; }
    public function getLevelName(): ?string   { return $this->levelName; }
    public function getAreas(): array         { return $this->areas; }

    /**
     * Inicjały do wyświetlenia w awatarze (np. "JK" dla "Jan Kowalski").
     */
    public function getInitials(): string
    {
        $first = mb_substr($this->firstName, 0, 1);
        $last  = mb_substr($this->lastName,  0, 1);
        return mb_strtoupper("{$first}{$last}");
    }

    public function jsonSerialize(): array
    {
        return [
            'membership_id' => $this->membershipId,
            'first_name'    => $this->firstName,
            'last_name'     => $this->lastName,
            'full_name'     => $this->getFullName(),
            'email'         => $this->email,
            'phone'         => $this->phone,
            'position_name' => $this->positionName,
            'level_name'    => $this->levelName,
            'areas'         => $this->areas,
        ];
    }
}

