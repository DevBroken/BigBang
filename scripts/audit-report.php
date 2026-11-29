<?php

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Scripts
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

class AuditReporter {
    private $auditDir;
    private $timestamp;
    
    public function __construct() {
        $this->auditDir = __DIR__ . '/../audit';
        $this->timestamp = date('Y-m-d_H-i-s');
        
        // Crear directorio de auditoría si no existe
        if (!is_dir($this->auditDir)) {
            mkdir($this->auditDir, 0755, true);
        }
    }
    
    public function generateAuditReport($devMode = false) {
        $name = 'audit_' . ($devMode ? 'dev' : 'pro') . '_' . $this->timestamp;
        $filename = $this->auditDir . '/' . $name . '.json';
        $htmlFilename = $this->auditDir . '/' . $name . '.html';
        
        // Ejecutar auditoría de Composer
        $auditData = $this->runComposerAudit($devMode);
        
        // Generar reporte JSON
        $report = [
            'timestamp' => date('Y-m-d H:i:s'),
            'mode' => $devMode ? 'development' : 'production',
            'composer_version' => $this->getComposerVersion(),
            'php_version' => PHP_VERSION,
            'os' => PHP_OS,
            'audit_results' => $auditData,
            'summary' => $this->generateSummary($auditData),
            'installed_packages' => $this->getInstalledPackages()
        ];
        
        file_put_contents($filename, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Generar reporte HTML
        $this->generateHtmlReport($report, $htmlFilename);
        
        echo "[OK] Reporte de auditoría generado:\n";
        echo "JSON: $filename\n";
        echo "HTML: $htmlFilename\n";
        
        return $filename;
    }
    
    private function runComposerAudit($devMode) {
        $command = 'composer audit --format=json';
        if ($devMode) {
            $command .= ' --dev';
        }
        
        $output = [];
        $returnVar = 0;
        
        exec($command, $output, $returnVar);
        
        if ($returnVar === 0) {
            return ['status' => 'success', 'issues' => [], 'output' => implode("\n", $output)];
        } else {
            $jsonOutput = implode("\n", $output);
            $data = json_decode($jsonOutput, true);
            
            return [
                'status' => 'issues_found',
                'issues' => $data['advisories'] ?? [],
                'exit_code' => $returnVar,
                'output' => $jsonOutput
            ];
        }
    }
    
    private function getComposerVersion() {
        $output = [];
        exec('composer --version', $output);
        return $output[0] ?? 'Unknown';
    }
    
    private function generateSummary($auditData) {
        $summary = [
            'total_packages' => count($this->getInstalledPackages()),
            'vulnerable_packages' => 0,
            'critical_issues' => 0,
            'high_issues' => 0,
            'medium_issues' => 0,
            'low_issues' => 0,
            'security_status' => 'SECURE'
        ];
        
        if (isset($auditData['issues']) && is_array($auditData['issues'])) {
            foreach ($auditData['issues'] as $package => $issues) {
                $summary['vulnerable_packages']++;
                foreach ($issues as $issue) {
                    $severity = strtolower($issue['severity'] ?? 'medium');
                    $summary[$severity . '_issues']++;
                }
            }
        }
        
        if ($summary['critical_issues'] > 0 || $summary['high_issues'] > 0) {
            $summary['security_status'] = 'CRITICAL';
        } elseif ($summary['medium_issues'] > 0) {
            $summary['security_status'] = 'WARNING';
        } elseif ($summary['low_issues'] > 0) {
            $summary['security_status'] = 'INFO';
        }
        
        return $summary;
    }
    
    private function getInstalledPackages() {
        $output = [];
        exec('composer show --installed', $output);
        
        $packages = [];
        if (empty($output)) {
            return $packages;
        }
        
        foreach ($output as $line) {
            // Saltar líneas vacías o encabezados
            if (empty(trim($line)) || strpos($line, 'name') === 0 || strpos($line, '---') === 0) {
                continue;
            }
            
            if (preg_match('/^([a-zA-Z0-9\-\/]+)\s+([^\s]+)/', $line, $matches)) {
                $packages[] = [
                    'name' => $matches[1],
                    'version' => $matches[2]
                ];
            }
        }
        
        return $packages;
    }
    
    private function generateHtmlReport($report, $filename) {
        $html = $this->getHtmlTemplate($report);
        file_put_contents($filename, $html);
    }
    
    private function getHtmlTemplate($report) {
        $statusColor = $this->getStatusColor($report['summary']['security_status']);
        
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Auditoría - BigBang</title>
    <link rel="stylesheet" href="../assets/css/lucide.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .header {
            border-bottom: 3px solid <?php echo $statusColor; ?>;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .title {
            color: #333;
            margin: 0;
            font-size: 2em;
        }
        .subtitle {
            color: #666;
            margin: 10px 0 0 0;
        }
        .status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
            margin-top: 10px;
            background-color: <?php echo $statusColor; ?>;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            border-left: 4px solid #007bff;
        }
        .card h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        .card .value {
            font-size: 2em;
            font-weight: bold;
            color: #007bff;
        }
        .packages-list {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        .package-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 10px;
        }
        .package-name {
            font-weight: bold;
            color: #333;
        }
        .package-version {
            color: #666;
            font-size: 0.9em;
        }
        .vulnerability {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 15px;
            margin: 10px 0;
        }
        .vulnerability.critical {
            background: #f8d7da;
            border-color: #f5c6cb;
        }
        .vulnerability.high {
            background: #fff3cd;
            border-color: #ffeaa7;
        }
        .vulnerability.medium {
            background: #d1ecf1;
            border-color: #bee5eb;
        }
        .vulnerability.low {
            background: #d4edda;
            border-color: #c3e6cb;
        }
        .timestamp {
            color: #666;
            font-size: 0.9em;
            text-align: right;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="title"><i class="icon-lock" aria-hidden="true"></i> Reporte de Auditoría de Seguridad</h1>
            <p class="subtitle">Proyecto: BigBang (devbroken/bigbang)</p>
            <span class="status"><?php echo $report['summary']['security_status']; ?></span>
        </div>
        
        <div class="grid">
            <div class="card">
                <h3><i class="icon-package" aria-hidden="true"></i> Paquetes Instalados</h3>
                <div class="value"><?php echo $report['summary']['total_packages']; ?></div>
            </div>
            <div class="card">
                <h3><i class="icon-alert-octagon" aria-hidden="true"></i> Paquetes Vulnerables</h3>
                <div class="value" style="color: <?php echo $report['summary']['vulnerable_packages'] > 0 ? '#dc3545' : '#28a745'; ?>">
                    <?php echo $report['summary']['vulnerable_packages']; ?>
                </div>
            </div>
            <div class="card">
                <h3><i class="icon-alert-triangle" aria-hidden="true"></i> Problemas Críticos</h3>
                <div class="value" style="color: #dc3545;"><?php echo $report['summary']['critical_issues']; ?></div>
            </div>
            <div class="card">
                <h3><i class="icon-alert-triangle" aria-hidden="true"></i> Problemas Altos</h3>
                <div class="value" style="color: #fd7e14;"><?php echo $report['summary']['high_issues']; ?></div>
            </div>
        </div>
        
        <?php if ($report['summary']['medium_issues'] > 0 || $report['summary']['low_issues'] > 0): ?>
        <div class="grid">
            <div class="card">
                <h3><i class="icon-alert-triangle" aria-hidden="true"></i> Problemas Medios</h3>
                <div class="value" style="color: #ffc107;"><?php echo $report['summary']['medium_issues']; ?></div>
            </div>
            <div class="card">
                <h3><i class="icon-info" aria-hidden="true"></i> Problemas Bajos</h3>
                <div class="value" style="color: #17a2b8;"><?php echo $report['summary']['low_issues']; ?></div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (isset($report['audit_results']['issues']) && !empty($report['audit_results']['issues'])): ?>
        <div class="vulnerabilities">
            <h3><i class="icon-search" aria-hidden="true"></i> Detalles de Vulnerabilidades</h3>
            <?php foreach ($report['audit_results']['issues'] as $package => $issues): ?>
                <?php foreach ($issues as $issue): ?>
                    <div class="vulnerability <?php echo strtolower($issue['severity'] ?? 'medium'); ?>">
                        <h4><?php echo htmlspecialchars($package); ?> - <?php echo htmlspecialchars($issue['title'] ?? 'Vulnerabilidad'); ?></h4>
                        <p><strong>Severidad:</strong> <?php echo htmlspecialchars($issue['severity'] ?? 'Desconocida'); ?></p>
                        <p><strong>Descripción:</strong> <?php echo htmlspecialchars($issue['description'] ?? 'No disponible'); ?></p>
                        <?php if (isset($issue['affected_versions'])): ?>
                            <p><strong>Versiones afectadas:</strong> <?php echo htmlspecialchars($issue['affected_versions']); ?></p>
                        <?php endif; ?>
                        <?php if (isset($issue['solution'])): ?>
                            <p><strong>Solución:</strong> <?php echo htmlspecialchars($issue['solution']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="packages-list">
            <h3><i class="icon-clipboard-list" aria-hidden="true"></i> Paquetes Instalados</h3>
            <?php foreach ($report['installed_packages'] as $package): ?>
                <div class="package-item">
                    <div class="package-name"><?php echo htmlspecialchars($package['name']); ?></div>
                    <div class="package-version">Versión: <?php echo htmlspecialchars($package['version']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="timestamp">
            Generado el: <?php echo $report['timestamp']; ?> | 
            Modo: <?php echo $report['mode']; ?> | 
            Composer: <?php echo $report['composer_version']; ?>
        </div>
    </div>
</body>
</html>
        <?php
        return ob_get_clean();
    }
    
    private function getStatusColor($status) {
        switch ($status) {
            case 'CRITICAL':
                return '#dc3545';
            case 'WARNING':
                return '#ffc107';
            case 'INFO':
                return '#17a2b8';
            case 'SECURE':
                return '#28a745';
            default:
                return '#6c757d';
        }
    }
}

// Ejecutar el script
$devMode = in_array('--dev', $argv);
$auditor = new AuditReporter();
$auditor->generateAuditReport($devMode);