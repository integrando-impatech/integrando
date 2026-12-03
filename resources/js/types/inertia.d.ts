import type { FlashedData, SharedData } from './pages';

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: SharedData;
        flashDataType: FlashedData;
    }
}
