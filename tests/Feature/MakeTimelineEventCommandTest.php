<?php

use Illuminate\Support\Facades\File;

function generatedEventPath(string $class = 'OrderShipped'): string
{
    return app_path("Timeline/{$class}.php");
}

afterEach(function () {
    File::deleteDirectory(app_path('Timeline'));
    File::delete(base_path('stubs/timeline-event.stub'));
});

it('generates a timeline event class', function () {
    $this->artisan('make:timeline-event', ['name' => 'OrderShipped'])
        ->expectsOutputToContain('config/timeline.php')
        ->assertSuccessful();

    expect(generatedEventPath())->toBeFile();

    $contents = file_get_contents(generatedEventPath());

    expect($contents)
        ->toContain('namespace App\Timeline;')
        ->toContain('use Paulohps\Timeline\Events\TimelineEvent;')
        ->toContain('class OrderShipped extends TimelineEvent')
        ->toContain("__('Order Shipped')");
});

it('does not overwrite an existing event without force', function () {
    $this->artisan('make:timeline-event', ['name' => 'OrderShipped'])->assertSuccessful();

    file_put_contents(generatedEventPath(), 'edited');

    $this->artisan('make:timeline-event', ['name' => 'OrderShipped'])->assertFailed();

    expect(file_get_contents(generatedEventPath()))->toBe('edited');
});

it('overwrites an existing event with force', function () {
    $this->artisan('make:timeline-event', ['name' => 'OrderShipped'])->assertSuccessful();

    file_put_contents(generatedEventPath(), 'edited');

    $this->artisan('make:timeline-event', ['name' => 'OrderShipped', '--force' => true])->assertSuccessful();

    expect(file_get_contents(generatedEventPath()))->toContain('class OrderShipped extends TimelineEvent');
});

it('prefers a published stub over the package default', function () {
    File::ensureDirectoryExists(base_path('stubs'));
    file_put_contents(
        base_path('stubs/timeline-event.stub'),
        "<?php\n\nnamespace {{ namespace }};\n\n// custom stub {{ label }}\nclass {{ class }} {}\n",
    );

    $this->artisan('make:timeline-event', ['name' => 'OrderShipped'])->assertSuccessful();

    expect(file_get_contents(generatedEventPath()))
        ->toContain('// custom stub Order Shipped');
});
