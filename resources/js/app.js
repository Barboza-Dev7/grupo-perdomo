

import Alpine from 'alpinejs';
import panelTabs from './panel-tabs';
import organigrama from '../../Modules/Organizacion/resources/assets/js/organigrama';

import { formularioPuesto, formularioOcupacion } from '../../Modules/Organizacion/resources/assets/js/puestos';

window.Alpine = Alpine;

Alpine.data('panelTabs', panelTabs);
Alpine.data('organigrama', organigrama);
Alpine.data('formularioPuesto', formularioPuesto);
Alpine.data('formularioOcupacion', formularioOcupacion);
Alpine.start();
