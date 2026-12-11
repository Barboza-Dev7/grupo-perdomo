const campos = ['empresa', 'sede', 'marca', 'area', 'departamento', 'cargo', 'ocupacion'];
const filtrosVacios = () => Object.fromEntries(campos.map((campo) => [campo, '']));
const ordenar = new Intl.Collator('es', { sensitivity: 'base' });
const normalizar = (valor) => valor.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es');

function lista(clase) {
    const elemento = document.createElement('ul');
    elemento.className = clase;
    return elemento;
}

export default function organigrama() {
    const nodos = new Map();
    const hijos = new Map();
    let catalogos;
    let todos;
    let resultados = [];
    let expandidos = new Set();
    let filtrados = new Set();
    let hijosVisibles = new Map();
    let tarjetas = new Map();
    let resultadoActual = -1;
    let escala = 1;
    let arrastre;
    let observador;

    return {
        filtros: filtrosVacios(),
        opciones: Object.fromEntries(campos.map((campo) => [campo, []])),
        consulta: '',
        buscando: false,
        total: 0,
        mensaje: '',
        porcentaje: '100%',
        pantallaCompleta: false,
        vistaAmpliada: false,

        get enPantallaCompleta() {
            return this.pantallaCompleta || this.vistaAmpliada;
        },

        init() {
            const datos = JSON.parse(this.$el.dataset.organigrama);
            catalogos = datos.catalogos;
            todos = datos.nodos.sort((a, b) => ordenar.compare(a.nombre, b.nombre));
            for (const nodo of todos) {
                nodo.nombreNormalizado = normalizar([nodo.nombre, nodo.ocupante].filter(Boolean).join(' '));
                nodos.set(nodo.id, nodo);
                if (!hijos.has(nodo.superior)) hijos.set(nodo.superior, []);
                hijos.get(nodo.superior).push(nodo.id);
            }

            this.total = todos.length;
            this.$nextTick(() => {
                this.aplicarFiltros();
                observador = new ResizeObserver(() => this.dibujarEscala());
                observador.observe(this.$refs.scene);
            });
        },

        destroy() {
            observador?.disconnect();
        },

        cambiarFiltro(campo, valor) {
            this.filtros[campo] = valor;
            this.aplicarFiltros();
        },

        buscarEmpleado() {
            this.aplicarFiltros(true);
        },

        limpiarFiltros() {
            this.filtros = filtrosVacios();
            this.consulta = '';
            this.aplicarFiltros();
        },

        aplicarFiltros(localizar = false) {
            let visibles = todos;
            const sedesDeEmpresa = (nodo) => nodo.sedes.filter((id) =>
                !this.filtros.empresa || catalogos.sedeEmpresa[id] === this.filtros.empresa);

            for (const campo of campos) {
                const idsDelNodo = (nodo) => {
                    if (campo === 'empresa') return nodo.empresas;
                    if (campo === 'sede') return sedesDeEmpresa(nodo);
                    if (campo === 'marca') {
                        return sedesDeEmpresa(nodo)
                            .filter((id) => !this.filtros.sede || id === this.filtros.sede)
                            .flatMap((id) => catalogos.marcasPorSede[id] ?? []);
                    }
                    return nodo[campo] === null ? [] : [nodo[campo]];
                };
                const ids = new Set(visibles.flatMap(idsDelNodo));

                this.opciones[campo] = Array.from(ids, (id) => ({ id, nombre: catalogos[campo][id] }))
                    .sort((a, b) => ordenar.compare(a.nombre, b.nombre));
                if (!ids.has(this.filtros[campo])) this.filtros[campo] = '';
                const valor = this.filtros[campo];
                if (valor) {
                    visibles = visibles.filter((nodo) => idsDelNodo(nodo).includes(valor));
                }
            }

            const termino = normalizar(this.consulta.trim()).split(/\s+/u).filter(Boolean);
            this.buscando = termino.length > 0;
            resultados = visibles.filter((nodo) => termino.every((palabra) => nodo.nombreNormalizado.includes(palabra)));
            this.total = resultados.length;
            resultadoActual = -1;
            filtrados = new Set(resultados.map((nodo) => nodo.id));
            const contexto = new Set(filtrados);
            expandidos = new Set();

            if (this.buscando || Object.values(this.filtros).some(Boolean)) {
                const recorridos = new Set();
                for (const nodo of resultados) {
                    let supervisor = nodo.superior;
                    while (supervisor !== null && !recorridos.has(supervisor)) {
                        recorridos.add(supervisor);
                        contexto.add(supervisor);
                        expandidos.add(supervisor);
                        supervisor = nodos.get(supervisor).superior;
                    }
                }
            } else {
                for (const raiz of hijos.get(null) ?? []) expandidos.add(raiz);
            }

            hijosVisibles = new Map();
            for (const nodo of todos) {
                if (!contexto.has(nodo.id)) continue;
                if (!hijosVisibles.has(nodo.superior)) hijosVisibles.set(nodo.superior, []);
                hijosVisibles.get(nodo.superior).push(nodo.id);
            }

            this.actualizarMensaje();
            this.renderizar();
            this.$nextTick(() => {
                if (localizar && this.buscando && resultados.length) {
                    this.siguienteResultado(1);
                } else {
                    this.centrar();
                }
            });
        },

        actualizarMensaje() {
            if (resultadoActual >= 0) {
                const nodo = resultados[resultadoActual];
                this.mensaje = (resultadoActual + 1) + ' de ' + this.total + ' coincidencias · ' + nodo.nombre + ' · ' + catalogos.cargo[nodo.cargo];
                return;
            }

            this.mensaje = this.total === 1 ? '1 puesto' : this.total + ' puestos';
            if (this.buscando) this.mensaje += this.total === 1 ? ' encontrado' : ' encontrados';
        },

        renderizar() {
            tarjetas = new Map();
            const fragmento = document.createDocumentFragment();
            const raices = hijosVisibles.get(null) ?? [];
            const ramas = raices.filter((id) => hijos.has(id));
            const independientes = raices.filter((id) => !hijos.has(id));

            if (ramas.length) {
                fragmento.append(this.grupo(ramas, 'org-chart-roots', independientes.length ? 'Ramas de supervisión' : null));
            }
            if (independientes.length) {
                fragmento.append(this.grupo(independientes, 'org-chart-independent', 'Puestos raíz independientes'));
            }

            this.$refs.scene.replaceChildren(fragmento);
            this.dibujarEscala();
        },

        grupo(raices, clase, titulo) {
            const grupo = document.createElement('section');
            grupo.className = 'org-chart-group';
            if (clase === 'org-chart-independent') {
                grupo.style.setProperty('--org-independent-columns', Math.min(4, raices.length));
            }
            if (titulo) {
                const encabezado = document.createElement('h2');
                encabezado.textContent = titulo;
                grupo.append(encabezado);
            }

            const raiz = lista(clase);
            grupo.append(raiz);
            const pendientes = [{ ids: raices, destino: raiz }];
            while (pendientes.length) {
                const { ids, destino } = pendientes.pop();
                for (const id of ids) {
                    const elemento = document.createElement('li');
                    const nodo = nodos.get(id);
                    const subordinados = hijosVisibles.get(id) ?? [];
                    const tarjeta = this.tarjeta(nodo, subordinados.length > 0);
                    tarjetas.set(id, tarjeta);
                    elemento.append(tarjeta);
                    destino.append(elemento);
                    if (subordinados.length && expandidos.has(id)) {
                        const rama = lista('org-chart-children');
                        rama.id = 'org-rama-' + id;
                        elemento.append(rama);
                        pendientes.push({ ids: subordinados, destino: rama });
                    }
                }
            }
            return grupo;
        },

        tarjeta(nodo, conRama) {
            const tarjeta = this.$refs.tarjeta.content.firstElementChild.cloneNode(true);
            const perfil = tarjeta.querySelector('[data-perfil]');
            perfil.href = nodo.perfil;
            tarjeta.dataset.puesto = nodo.id;
            tarjeta.classList.toggle('is-context', !filtrados.has(nodo.id));
            tarjeta.classList.toggle('is-match', this.buscando && filtrados.has(nodo.id));
            tarjeta.classList.toggle('is-selected', resultados[resultadoActual]?.id === nodo.id);
            tarjeta.querySelector('[data-nombre]').textContent = nodo.nombre;
            tarjeta.querySelector('[data-cargo]').textContent = catalogos.cargo[nodo.cargo];
            tarjeta.querySelector('[data-empresa]').textContent = [
                nodo.cobertura,
                nodo.sede ? catalogos.sede[nodo.sede] : 'Corporativo',
            ].join(' · ');

            const iniciales = tarjeta.querySelector('[data-iniciales]');
            iniciales.textContent = (nodo.ocupante ?? nodo.nombre).split(/\s+/u).filter(Boolean).slice(0, 2)
                .map((palabra) => Array.from(palabra)[0]).join('').toLocaleUpperCase('es');
            if (nodo.foto) {
                const foto = tarjeta.querySelector('[data-foto]');
                foto.addEventListener('error', () => { foto.hidden = true; }, { once: true });
                foto.src = nodo.foto;
                foto.hidden = false;
            }

            const cantidad = hijos.get(nodo.id)?.length ?? 0;
            tarjeta.querySelector('[data-subordinados]').textContent = cantidad + (cantidad === 1 ? ' puesto subordinado' : ' puestos subordinados');
            tarjeta.querySelector('[data-ocupacion]').textContent = catalogos.ocupacion[nodo.ocupacion];
            tarjeta.classList.toggle('is-vacant', nodo.ocupacion === 'vacante');
            const ocupante = tarjeta.querySelector('[data-ocupante]');
            if (nodo.perfilOcupante) {
                ocupante.hidden = false;
                ocupante.href = nodo.perfilOcupante;
                ocupante.textContent = nodo.ocupante;
            }
            const provisional = tarjeta.querySelector('[data-provisional]');
            if (nodo.supervision) {
                provisional.hidden = false;
                provisional.textContent = 'Supervisor provisional · ' + nodo.supervision;
            }

            if (conRama) {
                const boton = tarjeta.querySelector('[data-rama]');
                const expandida = expandidos.has(nodo.id);
                boton.hidden = false;
                boton.setAttribute('aria-expanded', String(expandida));
                if (expandida) boton.setAttribute('aria-controls', 'org-rama-' + nodo.id);
                boton.setAttribute('aria-label', (expandida ? 'Contraer rama de ' : 'Expandir rama de ') + nodo.nombre);
                boton.addEventListener('click', () => this.alternarRama(nodo.id));
            }
            return tarjeta;
        },

        alternarRama(id) {
            const antes = tarjetas.get(id).getBoundingClientRect();
            if (expandidos.has(id)) expandidos.delete(id);
            else expandidos.add(id);
            this.renderizar();
            const tarjeta = tarjetas.get(id);
            const despues = tarjeta.getBoundingClientRect();
            this.$refs.viewport.scrollBy(despues.left - antes.left, despues.top - antes.top);
            tarjeta.querySelector('[data-rama]')?.focus({ preventScroll: true });
        },

        expandirTodo() {
            expandidos = new Set(hijosVisibles.keys());
            this.renderizar();
        },

        contraerTodo() {
            expandidos.clear();
            this.renderizar();
            this.centrar();
        },

        siguienteResultado(paso) {
            if (!resultados.length) return;
            resultadoActual = resultadoActual < 0 ? 0 : (resultadoActual + paso + resultados.length) % resultados.length;
            const nodo = resultados[resultadoActual];
            let supervisor = nodo.superior;
            while (supervisor !== null) {
                expandidos.add(supervisor);
                supervisor = nodos.get(supervisor).superior;
            }
            this.actualizarMensaje();
            this.renderizar();
            const contenedor = this.$refs.viewport;
            const vista = contenedor.getBoundingClientRect();
            const tarjeta = tarjetas.get(nodo.id).getBoundingClientRect();
            contenedor.scrollBy(tarjeta.left - vista.left + (tarjeta.width - contenedor.clientWidth) / 2,
                tarjeta.top - vista.top + (tarjeta.height - contenedor.clientHeight) / 2);
        },

        dibujarEscala() {
            const { viewport, stage, scene } = this.$refs;
            if (!viewport?.clientWidth) return;
            const ancho = scene.offsetWidth * escala;
            const alto = scene.offsetHeight * escala;
            // El tamaño mínimo lo resuelve CSS sin realimentar las medidas de las barras.
            stage.style.width = Math.ceil(ancho) + 40 + 'px';
            stage.style.height = Math.ceil(alto) + 40 + 'px';
            scene.style.setProperty('--org-scene-scaled-width', ancho + 'px');
            scene.style.transform = 'scale(' + escala + ')';
            this.porcentaje = Math.round(escala * 100) + '%';
        },

        centrar() {
            if (!this.total) return;
            this.dibujarEscala();
            const vista = this.$refs.viewport;
            vista.scrollTo((vista.scrollWidth - vista.clientWidth) / 2, 0);
        },

        ajustar() {
            if (!this.total) return;
            const { viewport, scene } = this.$refs;
            escala = Math.max(0.01, Math.min(1, (viewport.clientWidth - 40) / scene.offsetWidth,
                (viewport.clientHeight - 40) / scene.offsetHeight));
            this.centrar();
        },

        cambiarZoom(factor, x, y) {
            if (!this.total) return;
            const { viewport, scene } = this.$refs;
            x ??= viewport.clientWidth / 2;
            y ??= viewport.clientHeight / 2;
            const puntoX = (viewport.scrollLeft + x - scene.offsetLeft) / escala;
            const puntoY = (viewport.scrollTop + y - scene.offsetTop) / escala;
            escala = Math.max(0.01, Math.min(2, escala * factor));
            this.dibujarEscala();
            viewport.scrollTo(puntoX * escala + scene.offsetLeft - x, puntoY * escala + scene.offsetTop - y);
        },

        zoomConRueda(evento) {
            const rect = this.$refs.viewport.getBoundingClientRect();
            this.cambiarZoom(evento.deltaY < 0 ? 1.1 : 1 / 1.1, evento.clientX - rect.left, evento.clientY - rect.top);
        },

        empezarArrastre(evento) {
            if (evento.pointerType === 'touch' || evento.button !== 0 || evento.target.closest('a, button')) return;
            const vista = this.$refs.viewport;
            if (evento.offsetX >= vista.clientWidth && evento.target === vista) return;
            arrastre = { id: evento.pointerId, x: evento.clientX, y: evento.clientY, izquierda: vista.scrollLeft, arriba: vista.scrollTop };
            vista.setPointerCapture(evento.pointerId);
            vista.classList.add('is-dragging');
        },

        arrastrar(evento) {
            if (arrastre?.id !== evento.pointerId) return;
            this.$refs.viewport.scrollTo(arrastre.izquierda + arrastre.x - evento.clientX, arrastre.arriba + arrastre.y - evento.clientY);
        },

        terminarArrastre() {
            arrastre = undefined;
            this.$refs.viewport.classList.remove('is-dragging');
        },

        async alternarPantallaCompleta() {
            if (this.vistaAmpliada) {
                this.vistaAmpliada = false;
                return;
            }

            const visualizador = this.$refs.visualizador;
            if (document.fullscreenElement === visualizador) {
                await document.exitFullscreen();
                this.pantallaCompleta = false;
                return;
            }

            try {
                await visualizador.requestFullscreen();
                this.pantallaCompleta = document.fullscreenElement === visualizador;
            } catch {
                this.vistaAmpliada = true;
            }
        },
    };
}
