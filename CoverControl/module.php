<?php

declare(strict_types=1);

/**
 * Folding shutters of one room (1 or 2 windows or doors) on LCN, template "Läden".
 *
 * Every shutter is operated through the hand key of the room module, exactly like a glass key:
 * kurz = automatic, lang = close, los = open. The direction relay of the shutter module shows the state
 * (on = closed), the manual relay of the room module shows manual. The shutter modules lock their keys
 * on wind and when the flat is unoccupied; the tile then fades and ignores taps.
 */
class CoverControl extends IPSModuleStrict
{
    private const STATUS_ELEMENTS = 201;
    private const STATUS_KEYS = 202;
    private const MAX_ELEMENTS = 2;

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyString('Elements', '[]');
        $this->RegisterPropertyInteger('Wind', 1);
        $this->RegisterPropertyInteger('Occupancy', 1);

        $this->SetVisualizationType(2);
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        if (!IPS_VariableProfileExists('CCCOV.Closed')) {
            IPS_CreateVariableProfile('CCCOV.Closed', VARIABLETYPE_BOOLEAN);
        }
        IPS_SetVariableProfileIcon('CCCOV.Closed', 'Shutter');
        IPS_SetVariableProfileAssociation('CCCOV.Closed', false, $this->Translate('Open'), '', -1);
        IPS_SetVariableProfileAssociation('CCCOV.Closed', true, $this->Translate('Closed'), '', -1);

        // Two variables per shutter for the TreeView; unused ones are removed.
        $elements = $this->elements();
        for ($i = 1; $i <= self::MAX_ELEMENTS; $i++) {
            if (isset($elements[$i - 1])) {
                $name = $this->elementName($elements[$i - 1], $i);
                $this->RegisterVariableBoolean('Closed' . $i, $name, 'CCCOV.Closed', $i * 10);
                $this->RegisterVariableBoolean('Automatic' . $i, $name . ' ' . $this->Translate('Automatic'), '~Switch', $i * 10 + 1);
                $this->EnableAction('Closed' . $i);
                $this->EnableAction('Automatic' . $i);
            } else {
                $this->UnregisterVariable('Closed' . $i);
                $this->UnregisterVariable('Automatic' . $i);
            }
        }

        foreach ($this->GetMessageList() as $sender => $messages) {
            foreach ($messages as $message) {
                $this->UnregisterMessage($sender, $message);
            }
        }
        foreach ($this->GetReferenceList() as $reference) {
            $this->UnregisterReference($reference);
        }

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }

        $status = $this->validate();
        $this->SetStatus($status);
        if ($status === IS_ACTIVE) {
            $variables = [$this->ReadPropertyInteger('Wind'), $this->ReadPropertyInteger('Occupancy')];
            foreach ($elements as $element) {
                $variables[] = $element['State'];
                $variables[] = $element['Manual'];
            }
            foreach (array_unique($variables) as $variable) {
                if ($this->exists($variable)) {
                    $this->RegisterReference($variable);
                    $this->RegisterMessage($variable, VM_UPDATE);
                }
            }
        }
        $this->pushState();
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->ApplyChanges();
            return;
        }
        if ($Message === VM_UPDATE) {
            $this->pushState();
        }
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        if (preg_match('/^(Closed|Automatic)([1-9])$/', $Ident, $match)) {
            $element = (int) $match[2] - 1;
            if ($match[1] === 'Closed') {
                $Value ? $this->Close($element) : $this->Open($element);
            } elseif ($Value) {
                $this->SetAuto($element);
            } else {
                // Manual without moving: there is no such key, so the variable simply stays.
                $this->pushState();
            }
            return;
        }
        switch ($Ident) {
            case 'Toggle':
                $element = (int) $Value;
                $state = $this->tileState();
                if (isset($state['elements'][$element])) {
                    $state['elements'][$element]['closed'] ? $this->Open($element) : $this->Close($element);
                }
                return;
            case 'Auto':
                $this->SetAuto((int) $Value);
                return;
        }
        throw new Exception('Invalid ident: ' . $Ident);
    }

    public function GetConfigurationForm(): string
    {
        return json_encode([
            'elements' => [
                [
                    'type'     => 'List',
                    'name'     => 'Elements',
                    'caption'  => 'Shutters (at most 2)',
                    'add'      => true,
                    'delete'   => true,
                    'changeOrder' => true,
                    'rowCount' => 2,
                    'columns'  => [
                        ['caption' => 'Name', 'name' => 'Caption', 'width' => '160px', 'add' => '', 'edit' => ['type' => 'ValidationTextBox']],
                        ['caption' => 'Type', 'name' => 'Type', 'width' => '110px', 'add' => 'window', 'edit' => ['type' => 'Select', 'options' => [
                            ['caption' => 'Window', 'value' => 'window'],
                            ['caption' => 'Door', 'value' => 'door']
                        ]]],
                        ['caption' => 'Direction relay (on = closed)', 'name' => 'State', 'width' => 'auto', 'add' => 1, 'edit' => ['type' => 'SelectVariable']],
                        ['caption' => 'Manual relay', 'name' => 'Manual', 'width' => 'auto', 'add' => 1, 'edit' => ['type' => 'SelectVariable']],
                        ['caption' => 'Hand key', 'name' => 'Key', 'width' => '90px', 'add' => 'A1', 'edit' => ['type' => 'ValidationTextBox']]
                    ]
                ],
                ['type' => 'Label', 'caption' => 'Commands go to the hand key of the LCN module of the manual relay: kurz = automatic, lang = close, los = open.'],
                ['type' => 'SelectVariable', 'name' => 'Wind', 'caption' => 'Wind (on = shutters locked)', 'width' => '400px'],
                ['type' => 'SelectVariable', 'name' => 'Occupancy', 'caption' => 'Occupancy (0 = unoccupied, shutters locked)', 'width' => '400px']
            ],
            'status' => [
                ['code' => self::STATUS_ELEMENTS, 'icon' => 'error', 'caption' => 'Add 1 or 2 shutters, each with a direction relay and a manual relay.'],
                ['code' => self::STATUS_KEYS, 'icon' => 'error', 'caption' => 'Hand keys are written as A1 to D8.']
            ]
        ]);
    }

    public function GetVisualizationTile(): string
    {
        $state = json_encode($this->tileState(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return str_replace('/*__STATE__*/{}', $state, file_get_contents(__DIR__ . '/module.html'));
    }

    // Public API ---------------------------------------------------------------------------------------

    /** Opens shutter 0 or 1 (manual). */
    public function Open(int $Element): bool
    {
        return $this->command($Element, 'O');
    }

    /** Closes shutter 0 or 1 (manual). */
    public function Close(int $Element): bool
    {
        return $this->command($Element, 'L');
    }

    /** Switches shutter 0 or 1 back to automatic. */
    public function SetAuto(int $Element): bool
    {
        return $this->command($Element, 'K');
    }

    // Helpers -------------------------------------------------------------------------------------------

    private function elements(): array
    {
        $elements = [];
        foreach (json_decode($this->ReadPropertyString('Elements'), true) ?: [] as $row) {
            $elements[] = [
                'Caption' => trim((string) ($row['Caption'] ?? '')),
                'Type'    => ($row['Type'] ?? 'window') === 'door' ? 'door' : 'window',
                'State'   => (int) ($row['State'] ?? 0),
                'Manual'  => (int) ($row['Manual'] ?? 0),
                'Key'     => strtoupper(trim((string) ($row['Key'] ?? '')))
            ];
        }
        return $elements;
    }

    private function elementName(array $element, int $number): string
    {
        if ($element['Caption'] !== '') {
            return $element['Caption'];
        }
        return $this->Translate($element['Type'] === 'door' ? 'Door' : 'Window') . ($number > 1 ? ' ' . $number : '');
    }

    private function exists(int $variable): bool
    {
        return $variable > 1 && IPS_VariableExists($variable);
    }

    private function validate(): int
    {
        $elements = $this->elements();
        if (count($elements) < 1 || count($elements) > self::MAX_ELEMENTS) {
            return self::STATUS_ELEMENTS;
        }
        foreach ($elements as $element) {
            if (!$this->exists($element['State']) || !$this->exists($element['Manual'])) {
                return self::STATUS_ELEMENTS;
            }
            if (!preg_match('/^[A-D][1-8]$/', $element['Key'])) {
                return self::STATUS_KEYS;
            }
        }
        return IS_ACTIVE;
    }

    private function on(int $variable): bool
    {
        return $this->exists($variable) && (float) GetValue($variable) > 0;
    }

    /** '' when the shutters may move, otherwise 'wind' or 'unoccupied'. */
    private function lockReason(): string
    {
        if ($this->on($this->ReadPropertyInteger('Wind'))) {
            return 'wind';
        }
        $occupancy = $this->ReadPropertyInteger('Occupancy');
        if ($this->exists($occupancy) && (float) GetValue($occupancy) <= 0) {
            return 'unoccupied';
        }
        return '';
    }

    private function command(int $Element, string $action): bool
    {
        $elements = $this->elements();
        if ($this->GetStatus() !== IS_ACTIVE || !isset($elements[$Element])) {
            $this->showMessage($this->Translate('The instance is not configured correctly.'));
            return false;
        }
        // The shutter modules ignore the movement anyway; the room would only switch to manual.
        if ($this->lockReason() !== '') {
            $this->pushState();
            return false;
        }
        $element = $elements[$Element];
        $module = IPS_GetInstance(IPS_GetParent($element['Manual']))['ConnectionID'];
        $tables = '----';
        $tables[ord($element['Key'][0]) - ord('A')] = $action;
        $bits = '00000000';
        $bits[(int) $element['Key'][1] - 1] = '1';
        $this->SendDebug('Send', $element['Key'] . ' ' . $action . ' → TS' . $tables . $bits, 0);
        try {
            $ok = @LCN_SendCommand($module, 'TS', $tables . $bits) !== false;
        } catch (Throwable $error) {
            $this->SendDebug('Send', $error->getMessage(), 0);
            $ok = false;
        }
        if (!$ok) {
            $this->showMessage($this->Translate('The command could not be sent.'));
        }
        return $ok;
    }

    private function tileState(): array
    {
        $state = [
            'valid'     => $this->GetStatus() === IS_ACTIVE,
            'texts'     => [
                'auto'       => $this->Translate('Auto'),
                'wind'       => $this->Translate('Wind'),
                'unoccupied' => $this->Translate('Unoccupied'),
                'invalid'    => $this->Translate('Not configured')
            ],
            'message'   => $this->GetBuffer('Message'),
            'messageId' => (int) $this->GetBuffer('MessageId')
        ];
        if (!$state['valid']) {
            return $state;
        }
        $state['lock'] = $this->lockReason();
        $state['elements'] = [];
        foreach ($this->elements() as $i => $element) {
            $state['elements'][] = [
                'name'   => $this->elementName($element, $i + 1),
                'type'   => $element['Type'],
                'closed' => $this->on($element['State']),
                'manual' => $this->on($element['Manual'])
            ];
        }
        return $state;
    }

    private function pushState(): void
    {
        $state = $this->tileState();
        if ($state['valid']) {
            foreach ($state['elements'] as $i => $element) {
                $n = $i + 1;
                if (@IPS_GetObjectIDByIdent('Closed' . $n, $this->InstanceID) && $this->GetValue('Closed' . $n) !== $element['closed']) {
                    $this->SetValue('Closed' . $n, $element['closed']);
                }
                if (@IPS_GetObjectIDByIdent('Automatic' . $n, $this->InstanceID) && $this->GetValue('Automatic' . $n) === $element['manual']) {
                    $this->SetValue('Automatic' . $n, !$element['manual']);
                }
            }
        }
        $this->UpdateVisualizationValue(json_encode($state));
    }

    private function showMessage(string $text): void
    {
        $this->SendDebug('Message', $text, 0);
        $this->SetBuffer('Message', $text);
        $this->SetBuffer('MessageId', (string) ((int) $this->GetBuffer('MessageId') + 1));
        $this->pushState();
    }
}
