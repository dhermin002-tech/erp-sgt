<?php

namespace Tests\Unit;

use App\Support\MessageNotification;
use PHPUnit\Framework\TestCase;

// DESIGN-3011 — texte affiché des notifications enregistrées.
class MessageNotificationTest extends TestCase
{
    public function test_l_ancien_emoji_devient_l_agent_ia(): void
    {
        $this->assertSame("Nouvelle tâche « X » créée par l'agent IA DevAgent KT.",
            MessageNotification::texte('Nouvelle tâche « X » créée par 🤖 DevAgent KT.'));
    }

    public function test_message_vide_donne_le_texte_par_defaut(): void
    {
        $this->assertSame('—', MessageNotification::texte(null));
        $this->assertSame('Notification', MessageNotification::texte('  ', 'Notification'));
    }

    public function test_un_message_ordinaire_est_inchange(): void
    {
        $this->assertSame('Tâche terminée.', MessageNotification::texte('Tâche terminée.'));
    }
}
