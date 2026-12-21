import { Link, usePage } from '@inertiajs/react';
import BackupController from '@/actions/App/Http/Controllers/Backup/BackupController';
import HealthController from '@/actions/App/Http/Controllers/System/HealthController';
import { DismissibleAlert } from '@/components/shared/dismissible-alert';
import type { BackupAlert } from '@/features/backups/types';

/**
 * Backup warnings at the top of every Admin page: red when a backup or the
 * test restore failed or a backup is missing, yellow when the USB copy or
 * test restore is overdue. The server sends the list only to Admin. Hidden
 * on the Backups page itself, which shows the same warnings in full. On
 * System health the bars have no x. Each bar can be closed with the x (see
 * DismissibleAlert).
 *
 * The HTTPS certificate bar (yellow in its last 30 days, red once it ended)
 * links to System health instead, and also shows on the Backups page.
 */
export function BackupAlerts() {
    const { props, url } = usePage();
    const { backupAlerts, auth } = props;
    const user = auth.user as typeof auth.user | null;
    const onBackups = url.startsWith('/backups');
    const alerts = ((backupAlerts ?? []) as BackupAlert[]).filter(
        (alert) => !onBackups || alert.link === 'health',
    );

    if (!user || user.role !== 'admin' || alerts.length === 0) {
        return null;
    }

    return (
        <div className="mb-3 grid gap-1 print:hidden">
            {alerts.map((alert) => (
                <DismissibleAlert
                    key={alert.message}
                    level={alert.level}
                    message={alert.message}
                    dismissible={!url.startsWith('/system/health')}
                >
                    <Link
                        href={
                            alert.link === 'health'
                                ? HealthController.url()
                                : BackupController.index.url()
                        }
                        className="underline underline-offset-2 max-lg:inline-flex max-lg:min-h-10 max-lg:items-center"
                    >
                        {alert.link === 'health'
                            ? 'Open System health'
                            : 'Open Backups'}
                    </Link>
                </DismissibleAlert>
            ))}
        </div>
    );
}
