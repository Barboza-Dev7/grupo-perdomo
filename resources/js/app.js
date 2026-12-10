

import Alpine from 'alpinejs';
import panelTabs from './panel-tabs';
import organigrama from '../../Modules/Organizacion/resources/assets/js/organigrama';

window.Alpine = Alpine;

Alpine.data('panelTabs', panelTabs);
Alpine.data('organigrama', organigrama);
Alpine.start();
