import Alpine from 'alpinejs';
import { dropzone } from './validate';

window.Alpine = Alpine;
Alpine.data('dropzone', dropzone);
Alpine.start();
