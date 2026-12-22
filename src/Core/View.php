<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function baseUrl(): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $dir === '' ? '' : $dir;
    }

    private const ROUTE_MAP = [
        '/' => 'index.php',
        '/login' => 'login.php',
        '/logout' => 'logout.php',
        '/schedules' => 'schedules.php',
        '/schedules/events' => 'schedule_events.php',
        '/schedules/save' => 'schedules.php?action=save',
        '/schedules/move' => 'schedules.php?action=move',
        '/schedules/status' => 'schedules.php?action=status',
        '/schedules/delete' => 'schedules.php?action=delete',
        '/academic-periods' => 'academic_periods.php',
        '/academic-periods/save' => 'academic_periods.php?action=save',
        '/programs' => 'programs.php',
        '/programs/save' => 'programs.php?action=save_program',
        '/sections/save' => 'programs.php?action=save_section',
        '/sections/delete' => 'programs.php?action=delete_section',
        '/rooms' => 'rooms.php',
        '/rooms/save' => 'rooms.php?action=save',
        '/rooms/delete' => 'rooms.php?action=delete',
        '/subjects' => 'subjects.php',
        '/subjects/save' => 'subjects.php?action=save',
        '/subjects/delete' => 'subjects.php?action=delete',
        '/faculty' => 'faculty.php',
        '/faculty/save' => 'faculty.php?action=save',
        '/faculty/delete' => 'faculty.php?action=delete',
        '/faculty/load-save' => 'faculty.php?action=load_save',
        '/faculty/other-assignment-save' => 'faculty.php?action=other_save',
        '/faculty/other-assignment-delete' => 'faculty.php?action=other_delete',
        '/faculty/import' => 'faculty.php?action=import',
        '/faculty/import-template' => 'faculty_import_template.php',
        '/course-offerings' => 'course_offerings.php',
        '/course-offerings/save' => 'course_offerings.php?action=save',
        '/course-offerings/delete' => 'course_offerings.php?action=delete',
        '/reports/room-utilization' => 'room_utilization.php',
        '/reports/student-program' => 'student_program.php',
        '/reports/faculty-program' => 'faculty_program.php',
        '/reports/official-time' => 'official_time.php',
        '/reports/official-time/generate' => 'official_time.php?action=generate',
        '/documents' => 'documents.php',
        '/audit-logs' => 'audit_logs.php',
    ];

    public static function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        if ($path === '//') {
            $path = '/';
        }
        $target = self::ROUTE_MAP[$path] ?? ltrim($path, '/');
        return self::baseUrl() . '/' . $target;
    }

    public static function rawUrl(string $path, array $query = []): string
    {
        $baseTarget = self::url($path);
        if (empty($query)) {
            return $baseTarget;
        }
        $sep = str_contains($baseTarget, '?') ? '&' : '?';
        return $baseTarget . $sep . http_build_query($query);
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::e(Session::csrfToken()) . '">';
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        $templatePath = dirname(__DIR__, 2) . '/templates/' . ltrim($template, '/') . '.php';
        if (!is_file($templatePath)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $layoutPath = dirname(__DIR__, 2) . '/templates/' . $layout . '.php';
            if (!is_file($layoutPath)) {
                throw new \RuntimeException("Layout not found: {$layout}");
            }
            require $layoutPath;
            return;
        }

        echo $content;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function renderToString(string $template, array $data = []): string
    {
        $templatePath = dirname(__DIR__, 2) . '/templates/' . ltrim($template, '/') . '.php';
        if (!is_file($templatePath)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        return (string) ob_get_clean();
    }
}
