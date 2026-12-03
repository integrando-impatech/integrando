import { faFilePdf } from '@fortawesome/free-solid-svg-icons';
import { useState } from 'react';

import type { Report } from '../pdf';
import { Alert } from './Alert';
import { Button } from './Button';

export function PdfButton({ report }: { report: () => Report }) {
    const [state, setState] = useState<'ready' | 'running' | 'failed'>('ready');

    async function save() {
        setState('running');

        try {
            const { savePdf } = await import('../pdf');
            await savePdf(report());
            setState('ready');
        } catch {
            setState('failed');
        }
    }

    return (
        <div className="space-y-2">
            <Button look="danger" small icon={faFilePdf} loading={state === 'running'} onClick={() => void save()}>
                Baixar Relatório PDF
            </Button>
            {state === 'failed' && (
                <Alert look="error">Não foi possível criar o arquivo. Recarregue a página e tente de novo.</Alert>
            )}
        </div>
    );
}
