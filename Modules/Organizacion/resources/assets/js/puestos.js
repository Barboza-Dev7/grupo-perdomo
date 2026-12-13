export function formularioPuesto() {
    return {
        empresa: '', sede: '', cargo: '', superior: '', cantidad: 1,
        catalogos: { sedes: [], cargos: [], superiores: [] },
        nombres: [], error: '', consultando: false,
        cobertura: 'empresa', empresasSeleccionadas: [], sedesSeleccionadas: [], todaEmpresa: false,
        init() {
            Object.assign(this, JSON.parse(this.$el.dataset.inicial));
            this.catalogos = JSON.parse(this.$el.dataset.catalogos);
            this.cantidad = Number(this.$el.elements.cantidad?.value || 1);
        },
        get sedesDisponibles() {
            return this.catalogos.sedes.filter((sede) => sede.empresa === this.empresa);
        },
        get cargosDisponibles() {
            const sede = this.sedesDisponibles.find((sede) => sede.id === this.sede);
            return sede ? this.catalogos.cargos.filter((cargo) => sede.areas.includes(cargo.areaId)) : this.catalogos.cargos;
        },
        get empresasIncluidas() {
            if (this.cobertura === 'grupo') return [];
            return this.cobertura === 'empresas' ? this.empresasSeleccionadas : (this.empresa ? [this.empresa] : []);
        },
        get cubrirTodaEmpresa() {
            return this.cobertura === 'empresa' && Boolean(this.sede) && this.todaEmpresa;
        },
        get superioresDisponibles() {
            return this.catalogos.superiores.filter(({ id, alcance }) => {
                if (id === this.superior || alcance === null) return true;
                if (this.cobertura === 'grupo' || !this.empresasIncluidas.length) return false;
                return this.empresasIncluidas.every((empresa) => {
                    if (!Object.hasOwn(alcance, empresa)) return false;
                    if (alcance[empresa] === null) return true;
                    if (this.cubrirTodaEmpresa) return false;
                    const sedes = this.catalogos.sedes.filter((sede) => sede.empresa === empresa
                        && (this.sedesSeleccionadas.includes(sede.id) || (this.cobertura === 'empresa' && this.sede === sede.id)));
                    return sedes.length && sedes.every((sede) => alcance[empresa].includes(Number(sede.id)));
                });
            });
        },
        cambiarSede() {
            this.cargo = '';
            this.todaEmpresa = false;
            if (this.cobertura === 'empresa' && this.sede && !this.sedesSeleccionadas.includes(this.sede)) {
                this.sedesSeleccionadas.push(this.sede);
            }
            this.nombres = [];
        },
        cambiarCobertura() {
            if (this.cobertura === 'empresas' && this.empresa && !this.empresasSeleccionadas.includes(this.empresa)) {
                this.empresasSeleccionadas.push(this.empresa);
            }
            this.limpiarCobertura();
        },
        limpiarCobertura() {
            const sedes = this.catalogos.sedes.filter((sede) => this.empresasIncluidas.includes(sede.empresa));
            this.sedesSeleccionadas = this.sedesSeleccionadas.filter((id) => sedes.some((sede) => sede.id === id));
            this.nombres = [];
        },
        get cargoElegido() {
            return this.catalogos.cargos.find((cargo) => cargo.id === this.cargo);
        },
        async vistaPrevia(formulario, url) {
            if (!formulario.reportValidity()) return;

            this.error = '';
            this.nombres = [];
            this.consultando = true;
            const datos = new FormData(formulario);
            try {
                const respuesta = await fetch(url, { method: 'POST', headers: { Accept: 'application/json' }, body: datos });
                const contenido = await respuesta.json();
                if (!respuesta.ok) throw new Error(contenido.message || 'No se pudo preparar la vista previa.');

                const actuales = new FormData(formulario);
                if (new URLSearchParams(actuales).toString() === new URLSearchParams(datos).toString()) {
                    this.nombres = contenido.nombres;
                }
            } catch (error) {
                this.error = error.message;
            } finally {
                this.consultando = false;
            }
        },
    };
}

export function formularioOcupacion() {
    return {
        puestos: [], puesto: '', empresa: '', sede: '', cargo: '', inicio: '', fin: '', principal: '', temporal: false, tipoOriginal: null, origen: '',
        init() {
            this.puestos = JSON.parse(this.$el.dataset.puestos);
            Object.assign(this, JSON.parse(this.$el.dataset.inicial));
        },
        get cambiaTipo() {
            return this.tipoOriginal !== null && (this.principal !== this.tipoOriginal.principal || this.temporal !== this.tipoOriginal.temporal);
        },
        get disponibles() {
            if (!this.inicio || (this.fin && this.fin < this.inicio)) return [];
            return this.puestos.filter((puesto) =>
                puesto.id !== this.origen
                && (!this.empresa || puesto.empresas.some(({ id }) => id === this.empresa))
                && (!this.sede || this.sedesDelPuesto(puesto).some(({ id }) => id === this.sede))
                && (!this.cargo || puesto.cargo === this.cargo)
                && !puesto.periodos.some(({ inicio, fin }) => (!fin || fin >= this.inicio) && (!this.fin || inicio <= this.fin))
            );
        },
        get elegido() {
            return this.disponibles.find((puesto) => puesto.id === this.puesto);
        },
        sedesDelPuesto(puesto) {
            return puesto.sedes.filter(({ empresa }) => !this.empresa || empresa === this.empresa);
        },
        opciones(campo) {
            const opciones = new Map();
            for (const puesto of this.puestos) {
                if (campo !== 'empresa' && this.empresa && !puesto.empresas.some(({ id }) => id === this.empresa)) continue;
                const entradas = campo === 'empresa' ? puesto.empresas : campo === 'sede' ? this.sedesDelPuesto(puesto)
                    : [{ id: puesto.cargo, nombre: puesto.cargoNombre }];
                for (const { id, nombre } of entradas) opciones.set(id, nombre);
            }
            return Array.from(opciones, ([id, nombre]) => ({ id, nombre }));
        },
        validarPuesto() {
            if (this.sede && !this.opciones('sede').some(({ id }) => id === this.sede)) this.sede = '';
            if (this.cargo && !this.opciones('cargo').some(({ id }) => id === this.cargo)) this.cargo = '';
            if (!this.elegido) this.puesto = '';
        },
    };
}
