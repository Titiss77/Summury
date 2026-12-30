<?php
use CodeIgniter\CodeIgniter;
use CodeIgniter\HTTP\Header;

$errorId = uniqid('error', true);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">\n    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">

    <title><?php echo esc($title); ?></title>
    <?php $rootCssVersion = file_exists(FCPATH.'assets/css/global/root.css') ? filemtime(FCPATH.'assets/css/global/root.css') : '1';
$errorCssVersion = file_exists(FCPATH.'assets/css/global/error-debug.css') ? filemtime(FCPATH.'assets/css/global/error-debug.css') : '1'; ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/root.css?v='.$rootCssVersion); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/error-debug.css?v='.$errorCssVersion); ?>">


    <script>
        <?php echo file_get_contents(__DIR__.DIRECTORY_SEPARATOR.'debug.js'); ?>
    </script>
    <?php $errorPagesCssVersion = is_file(FCPATH.'assets/css/global/error-pages.css') ? (string) filemtime(FCPATH.'assets/css/global/error-pages.css') : '1'; ?>\n    <link rel="stylesheet" href="<?= esc(base_url('assets/css/global/error-pages.css?v='.$errorPagesCssVersion), 'attr') ?>">\n</head>
<body class="error-page error-debug-page" onload="init()">

    <!-- Header -->
    <div class="header">
        <div class="environment">
            Displayed at <?php echo esc(date('H:i:sa')); ?> &mdash;
            PHP: <?php echo esc(PHP_VERSION); ?>  &mdash;
            CodeIgniter: <?php echo esc(CodeIgniter::CI_VERSION); ?> --
            Environment: <?php echo ENVIRONMENT; ?>
        </div>
        <div class="container">
            <h1><?php echo esc($title), esc($exception->getCode() ? ' #'.$exception->getCode() : ''); ?></h1>
            <p>
                <?php echo nl2br(esc($exception->getMessage())); ?>
                <a href="https://www.duckduckgo.com/?q=<?php echo urlencode($title.' '.preg_replace('#\'.*\'|".*"#Us', '', $exception->getMessage())); ?>"
                   rel="noreferrer" target="_blank">search &rarr;</a>
            </p>
        </div>
    </div>

    <!-- Source -->
    <div class="container">
        <p><b><?php echo esc(clean_path($file)); ?></b> at line <b><?php echo esc($line); ?></b></p>

        <?php if (is_file($file)) { ?>
            <div class="source">
                <?php echo static::highlightFile($file, $line, 15); ?>
            </div>
        <?php } ?>
    </div>

    <div class="container">
        <?php
    $last = $exception;

while ($prevException = $last->getPrevious()) {
    $last = $prevException;
    ?>

    <pre>
    Caused by:
    <?php echo esc($prevException::class), esc($prevException->getCode() ? ' #'.$prevException->getCode() : ''); ?>

    <?php echo nl2br(esc($prevException->getMessage())); ?>
    <a href="https://www.duckduckgo.com/?q=<?php echo urlencode($prevException::class.' '.preg_replace('#\'.*\'|".*"#Us', '', $prevException->getMessage())); ?>"
       rel="noreferrer" target="_blank">search &rarr;</a>
    <?php echo esc(clean_path($prevException->getFile()).':'.$prevException->getLine()); ?>
    </pre>

        <?php
}
?>
    </div>

    <?php if (defined('SHOW_DEBUG_BACKTRACE') && SHOW_DEBUG_BACKTRACE) { ?>
    <div class="container">

        <ul class="tabs" id="tabs">
            <li><a href="#backtrace">Backtrace</a></li>
            <li><a href="#server">Server</a></li>
            <li><a href="#request">Request</a></li>
            <li><a href="#response">Response</a></li>
            <li><a href="#files">Files</a></li>
            <li><a href="#memory">Memory</a></li>
        </ul>

        <div class="tab-content">

            <!-- Backtrace -->
            <div class="content" id="backtrace">

                <ol class="trace">
                <?php foreach ($trace as $index => $row) { ?>

                    <li>
                        <p>
                            <!-- Trace info -->
                            <?php if (isset($row['file']) && is_file($row['file'])) { ?>
                                <?php
                        if (isset($row['function']) && in_array($row['function'], ['include', 'include_once', 'require', 'require_once'], true)) {
                            echo esc($row['function'].' '.clean_path($row['file']));
                        } else {
                            echo esc(clean_path($row['file']).' : '.$row['line']);
                        }
                                ?>
                            <?php } else { ?>
                                {PHP internal code}
                            <?php } ?>

                            <!-- Class/Method -->
                            <?php if (isset($row['class'])) { ?>
                                &nbsp;&nbsp;&mdash;&nbsp;&nbsp;<?php echo esc($row['class'].$row['type'].$row['function']); ?>
                                <?php if (!empty($row['args'])) { ?>
                                    <?php $argsId = $errorId.'args'.$index; ?>
                                    ( <a href="#" onclick="return toggle('<?php echo esc($argsId, 'attr'); ?>');">arguments</a> )
                                    <div class="args" id="<?php echo esc($argsId, 'attr'); ?>">
                                        <table cellspacing="0">

                                        <?php
                                        $params = null;
                                    // Reflection by name is not available for closure function
                                    if (!str_ends_with($row['function'], '}')) {
                                        $mirror = isset($row['class']) ? new ReflectionMethod($row['class'], $row['function']) : new ReflectionFunction($row['function']);
                                        $params = $mirror->getParameters();
                                    }

                                    foreach ($row['args'] as $key => $value) { ?>
                                            <tr>
                                                <td><code><?php echo esc(isset($params[$key]) ? '$'.$params[$key]->name : "#{$key}"); ?></code></td>
                                                <td><pre><?php echo esc(print_r($value, true)); ?></pre></td>
                                            </tr>
                                        <?php } ?>

                                        </table>
                                    </div>
                                <?php } else { ?>
                                    ()
                                <?php } ?>
                            <?php } ?>

                            <?php if (!isset($row['class']) && isset($row['function'])) { ?>
                                &nbsp;&nbsp;&mdash;&nbsp;&nbsp;    <?php echo esc($row['function']); ?>()
                            <?php } ?>
                        </p>

                        <!-- Source? -->
                        <?php if (isset($row['file']) && is_file($row['file']) && isset($row['class'])) { ?>
                            <div class="source">
                                <?php echo static::highlightFile($row['file'], $row['line']); ?>
                            </div>
                        <?php } ?>
                    </li>

                <?php } ?>
                </ol>

            </div>

            <!-- Server -->
            <div class="content" id="server">
                <?php foreach (['_SERVER', '_SESSION'] as $var) { ?>
                    <?php
                    if (empty($GLOBALS[$var]) || !is_array($GLOBALS[$var])) {
                        continue;
                    } ?>

                    <h3>$<?php echo esc($var); ?></h3>

                    <table>
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($GLOBALS[$var] as $key => $value) { ?>
                            <tr>
                                <td><?php echo esc($key); ?></td>
                                <td>
                                    <?php if (is_string($value)) { ?>
                                        <?php echo esc($value); ?>
                                    <?php } else { ?>
                                        <pre><?php echo esc(print_r($value, true)); ?></pre>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>

                <?php } ?>

                <!-- Constants -->
                <?php $constants = get_defined_constants(true); ?>
                <?php if (!empty($constants['user'])) { ?>
                    <h3>Constants</h3>

                    <table>
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($constants['user'] as $key => $value) { ?>
                            <tr>
                                <td><?php echo esc($key); ?></td>
                                <td>
                                    <?php if (is_string($value)) { ?>
                                        <?php echo esc($value); ?>
                                    <?php } else { ?>
                                        <pre><?php echo esc(print_r($value, true)); ?></pre>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>

            <!-- Request -->
            <div class="content" id="request">
                <?php $request = service('request'); ?>

                <table>
                    <tbody>
                        <tr>
                            <td class="php-css-p80uc2">Path</td>
                            <td><?php echo esc($request->getUri()); ?></td>
                        </tr>
                        <tr>
                            <td>HTTP Method</td>
                            <td><?php echo esc($request->getMethod()); ?></td>
                        </tr>
                        <tr>
                            <td>IP Address</td>
                            <td><?php echo esc($request->getIPAddress()); ?></td>
                        </tr>
                        <tr>
                            <td class="php-css-p80uc2">Is AJAX Request?</td>
                            <td><?php echo $request->isAJAX() ? 'yes' : 'no'; ?></td>
                        </tr>
                        <tr>
                            <td>Is CLI Request?</td>
                            <td><?php echo $request->isCLI() ? 'yes' : 'no'; ?></td>
                        </tr>
                        <tr>
                            <td>Is Secure Request?</td>
                            <td><?php echo $request->isSecure() ? 'yes' : 'no'; ?></td>
                        </tr>
                        <tr>
                            <td>User Agent</td>
                            <td><?php echo esc($request->getUserAgent()->getAgentString()); ?></td>
                        </tr>

                    </tbody>
                </table>


                <?php $empty = true; ?>
                <?php foreach (['_GET', '_POST', '_COOKIE'] as $var) { ?>
                    <?php
                    if (empty($GLOBALS[$var]) || !is_array($GLOBALS[$var])) {
                        continue;
                    } ?>

                    <?php $empty = false; ?>

                    <h3>$<?php echo esc($var); ?></h3>

                    <table class="php-css-d8ijib">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($GLOBALS[$var] as $key => $value) { ?>
                            <tr>
                                <td><?php echo esc($key); ?></td>
                                <td>
                                    <?php if (is_string($value)) { ?>
                                        <?php echo esc($value); ?>
                                    <?php } else { ?>
                                        <pre><?php echo esc(print_r($value, true)); ?></pre>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>

                <?php } ?>

                <?php if ($empty) { ?>

                    <div class="alert">
                        No $_GET, $_POST, or $_COOKIE Information to show.
                    </div>

                <?php } ?>

                <?php $headers = $request->headers(); ?>
                <?php if (!empty($headers)) { ?>

                    <h3>Headers</h3>

                    <table>
                        <thead>
                            <tr>
                                <th>Header</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($headers as $name => $value) { ?>
                            <tr>
                                <td><?php echo esc($name, 'html'); ?></td>
                                <td>
                                <?php
                                if ($value instanceof Header) {
                                    echo esc($value->getValueLine(), 'html');
                                } else {
                                    foreach ($value as $i => $header) {
                                        echo ' ('.$i + 1 .') '.esc($header->getValueLine(), 'html');
                                    }
                                }
                            ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>

                <?php } ?>
            </div>

            <!-- Response -->
            <?php
                $response = service('response');
        $response->setStatusCode(http_response_code());
        ?>
            <div class="content" id="response">
                <table>
                    <tr>
                        <td class="php-css-5ypsal">Response Status</td>
                        <td><?php echo esc($response->getStatusCode().' - '.$response->getReasonPhrase()); ?></td>
                    </tr>
                </table>

                <?php $headers = $response->headers(); ?>
                <?php if (!empty($headers)) { ?>
                    <h3>Headers</h3>

                    <table>
                        <thead>
                            <tr>
                                <th>Header</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($headers as $name => $value) { ?>
                            <tr>
                                <td><?php echo esc($name, 'html'); ?></td>
                                <td>
                                <?php
                            if ($value instanceof Header) {
                                echo esc($response->getHeaderLine($name), 'html');
                            } else {
                                foreach ($value as $i => $header) {
                                    echo ' ('.$i + 1 .') '.esc($header->getValueLine(), 'html');
                                }
                            }
                            ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>

                <?php } ?>
            </div>

            <!-- Files -->
            <div class="content" id="files">
                <?php $files = get_included_files(); ?>

                <ol>
                <?php foreach ($files as $file) { ?>
                    <li><?php echo esc(clean_path($file)); ?></li>
                <?php } ?>
                </ol>
            </div>

            <!-- Memory -->
            <div class="content" id="memory">

                <table>
                    <tbody>
                        <tr>
                            <td>Memory Usage</td>
                            <td><?php echo esc(static::describeMemory(memory_get_usage(true))); ?></td>
                        </tr>
                        <tr>
                            <td class="php-css-m8qeq0">Peak Memory Usage:</td>
                            <td><?php echo esc(static::describeMemory(memory_get_peak_usage(true))); ?></td>
                        </tr>
                        <tr>
                            <td>Memory Limit:</td>
                            <td><?php echo esc(ini_get('memory_limit')); ?></td>
                        </tr>
                    </tbody>
                </table>

            </div>

        </div>  <!-- /tab-content -->

    </div> <!-- /container -->
    <?php } ?>

</body>
</html>
