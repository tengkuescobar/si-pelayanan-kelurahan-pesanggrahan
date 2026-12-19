<?php
namespace Tests\Unit;

use App\Models\Application;
use PHPUnit\Framework\TestCase;

class ApplicationStatesTest extends TestCase
{
    public function test_only_drafts_and_citizen_revisions_are_editable(): void
    {
        $editable = array_filter(array_keys(Application::LABELS), fn($state) => (new Application(['status'=>$state]))->editable());
        $this->assertSame(['draft', 'revision'],array_values($editable));
        $this->assertNotSame(Application::LABELS['completed'],Application::LABELS['received']);
    }
}
