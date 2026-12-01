warning: in the working copy of 'bin/mail-cookies-test.php', LF will be replaced by CRLF the next time Git touches it
[1mdiff --git a/bin/mail-cookies-test.php b/bin/mail-cookies-test.php[m
[1mindex b314a60..0819c27 100644[m
[1m--- a/bin/mail-cookies-test.php[m
[1m+++ b/bin/mail-cookies-test.php[m
[36m@@ -67,22 +67,74 @@[m [m$tokenHash = $tokenHasher->hash($token);[m
 $expect(strlen($tokenHash) === 64 && !hash_equals($token, $tokenHash), 'En persistencia se usaría un HMAC distinto del token original');[m
 $expect(hash_equals($tokenHash, $tokenHasher->hash($token)), 'El HMAC del token es determinista para la misma APP_KEY');[m
 [m
[31m-$strongAppKey = (string) getenv('APP_KEY');[m
[32m+[m
[32m+[m[32m$originalAppKeyEnvExists = array_key_exists('APP_KEY', $_ENV);[m
[32m+[m[32m$originalAppKeyEnv = $_ENV['APP_KEY'] ?? null;[m
[32m+[m
[32m+[m[32m$originalAppKeyServerExists = array_key_exists('APP_KEY', $_SERVER);[m
[32m+[m[32m$originalAppKeyServer = $_SERVER['APP_KEY'] ?? null;[m
[32m+[m
[32m+[m[32m$originalAppKeyProcess = getenv('APP_KEY');[m
[32m+[m
[32m+[m[32m// Fuerza la clave corta en todas las fuentes que Env::get() consulta.[m
[32m+[m[32m$_ENV['APP_KEY'] = 'clave-corta';[m
[32m+[m[32m$_SERVER['APP_KEY'] = 'clave-corta';[m
 putenv('APP_KEY=clave-corta');[m
[32m+[m
 $weakConfig = new Config($basePath . '/config');[m
[32m+[m
 try {[m
     (new TokenHasher($weakConfig))->hash($token);[m
[31m-    $expect(false, 'TokenHasher debe rechazar una APP_KEY menor de 32 caracteres');[m
[32m+[m[32m    $expect([m
[32m+[m[32m        false,[m
[32m+[m[32m        'TokenHasher debe rechazar una APP_KEY menor de 32 caracteres'[m
[32m+[m[32m    );[m
 } catch (RuntimeException) {[m
[31m-    $expect(true, 'TokenHasher rechaza una APP_KEY menor de 32 caracteres');[m
[32m+[m[32m    $expect([m
[32m+[m[32m        true,[m
[32m+[m[32m        'TokenHasher rechaza una APP_KEY menor de 32 caracteres'[m
[32m+[m[32m    );[m
 }[m
[32m+[m
 try {[m
[31m-    (new CookieHelper($weakConfig))->create('sigimo_test', 'valor');[m
[31m-    $expect(false, 'CookieHelper debe rechazar una APP_KEY menor de 32 caracteres');[m
[32m+[m[32m    (new CookieHelper($weakConfig))->create([m
[32m+[m[32m        'sigimo_test',[m
[32m+[m[32m        'valor'[m
[32m+[m[32m    );[m
[32m+[m
[32m+[m[32m    $expect([m
[32m+[m[32m        false,[m
[32m+[m[32m        'CookieHelper debe rechazar una APP_KEY menor de 32 caracteres'[m
[32m+[m[32m    );[m
 } catch (InvalidArgumentException) {[m
[31m-    $expect(true, 'CookieHelper rechaza una APP_KEY menor de 32 caracteres');[m
[32m+[m[32m    $expect([m
[32m+[m[32m        true,[m
[32m+[m[32m        'CookieHelper rechaza una APP_KEY menor de 32 caracteres'[m
[32m+[m[32m    );[m
 }[m
[31m-putenv('APP_KEY=' . $strongAppKey);[m
[32m+[m
[32m+[m[32m// Restaura getenv().[m
[32m+[m[32mif ($originalAppKeyProcess === false) {[m
[32m+[m[32m    putenv('APP_KEY');[m
[32m+[m[32m} else {[m
[32m+[m[32m    putenv('APP_KEY=' . $originalAppKeyProcess);[m
[32m+[m[32m}[m
[32m+[m
[32m+[m[32m// Restaura $_ENV.[m
[32m+[m[32mif ($originalAppKeyEnvExists) {[m
[32m+[m[32m    $_ENV['APP_KEY'] = $originalAppKeyEnv;[m
[32m+[m[32m} else {[m
[32m+[m[32m    unset($_ENV['APP_KEY']);[m
[32m+[m[32m}[m
[32m+[m
[32m+[m[32m// Restaura $_SERVER.[m
[32m+[m[32mif ($originalAppKeyServerExists) {[m
[32m+[m[32m    $_SERVER['APP_KEY'] = $originalAppKeyServer;[m
[32m+[m[32m} else {[m
[32m+[m[32m    unset($_SERVER['APP_KEY']);[m
[32m+[m[32m}[m
[32m+[m
[32m+[m
 [m
 $header = $cookieHelper->create('sigimo_test', 'valor sensible a integridad', time() + 3600, [[m
     'secure' => true,[m
