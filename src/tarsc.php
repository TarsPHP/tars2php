<?php
// The Composer entry point owns PHP configuration. Only IDL paths and values
// cross the process boundary. Preserve paths relative to the caller's cwd.
function runTarsc($config)
{
    if (empty($config['tarsFiles']) || !is_array($config['tarsFiles'])) {
        throw new InvalidArgumentException('Expected non-empty tarsFiles array');
    }
    $args = array('--compat=tars2php', '--composer');
    foreach (array('appName', 'serverName', 'objName', 'namespacePrefix') as $key) {
        $value = isset($config[$key]) ? $config[$key] : '';
        if ($key === 'namespacePrefix' && $value === '') {
            continue;
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $value)) {
            throw new InvalidArgumentException("Invalid $key");
        }
        $args[] = '--'.$key.'='.$value;
    }
    $args[] = '--withServant='.(empty($config['withServant']) ? 'false' : 'true');
    $args[] = '--dir='.(empty($config['dstPath']) ? '.' : $config['dstPath']);
    $args[] = '--';
    foreach ($config['tarsFiles'] as $file) {
        if (!is_file($file) || substr($file, -5) !== '.tars') {
            throw new InvalidArgumentException('Expected an existing .tars file');
        }
        $args[] = $file;
    }

    $scripts = dirname(__DIR__).'/scripts/';
    $cmd = DIRECTORY_SEPARATOR === '\\'
        ? array('powershell.exe', '-NoProfile', '-NonInteractive', '-File', $scripts.'install-tarsc.ps1', '-Ensure')
        : array('sh', $scripts.'install-tarsc.sh', '--ensure');
    if (PHP_VERSION_ID < 70400) $cmd = implode(' ', array_map('escapeshellarg', $cmd));
    $proc = proc_open($cmd, array(STDIN, array('pipe', 'w'), STDERR), $pipes);
    if (!is_resource($proc)) throw new RuntimeException('Cannot start tarsc resolver');
    $tool = rtrim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    if (proc_close($proc) !== 0) throw new RuntimeException('Cannot resolve locked tarsc');
    if (!preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $tool) || !is_file($tool) || !is_executable($tool)) {
        throw new InvalidArgumentException('Expected absolute path to executable tarsc');
    }
    if (getenv('TARSC_BIN') && realpath(getenv('TARSC_BIN')) !== realpath($tool)) {
        throw new InvalidArgumentException('Conflicting TARSC_EXECUTABLE and TARSC_BIN');
    }
    array_unshift($args, $tool);
    if (PHP_VERSION_ID < 70400) {
        $args = implode(' ', array_map('escapeshellarg', $args));
    }
    $proc = proc_open($args, array(STDIN, STDOUT, STDERR), $pipes);
    return is_resource($proc) ? proc_close($proc) : 1;
}
