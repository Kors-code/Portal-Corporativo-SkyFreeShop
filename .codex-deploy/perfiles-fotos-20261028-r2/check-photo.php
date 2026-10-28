<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\User;
use App\Http\Controllers\ProfilePhotoController;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
$fixture = tempnam(sys_get_temp_dir(), 'avatar-check-');
$bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=');
file_put_contents($fixture, $bytes);
$stored = null;
DB::beginTransaction();
try {
    $user = User::where('role','administrativo')->whereNull('profile_photo_path')->lockForUpdate()->firstOrFail();
    $request = Request::create('/perfil/foto','POST',[],[],['photo' => new UploadedFile($fixture,'avatar.png','image/png',null,true)]);
    $request->setUserResolver(fn () => $user);
    $request->headers->set('Accept','application/json');
    $controller = app(ProfilePhotoController::class);
    $response = $controller->store($request);
    $stored = $user->fresh()->profile_photo_path;
    if ($response->getStatusCode() !== 200 || !$stored || !Storage::disk('local')->exists($stored)) throw new RuntimeException('Upload failed');
    $image = $controller->show($request);
    ob_start(); $image->sendContent(); $actual = ob_get_clean();
    if ($actual !== $bytes) throw new RuntimeException('Photo bytes differ');
    echo "PHOTO_UPLOAD_AND_PRIVATE_READ_OK\n";
} finally {
    DB::rollBack();
    if ($stored) Storage::disk('local')->delete($stored);
    if (file_exists($fixture)) unlink($fixture);
}
echo "TEST_PHOTO_REMOVED_AND_ACCOUNT_UNCHANGED\n";
