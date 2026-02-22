-- diagnostics.sql (checks for integrity)
SELECT 'planificacion_academica' AS table_name, COUNT(*) FROM public.planificacion_academica;
SELECT 'planificacion_horario' AS table_name, COUNT(*) FROM public.planificacion_horario;
SELECT * FROM public.planificacion_academica WHERE cedula_doc IS NULL LIMIT 50;
SELECT ph.* FROM public.planificacion_horario ph LEFT JOIN public.planificacion_academica pa ON ph.cod_grupo = pa.cod_grupo WHERE pa.cod_grupo IS NULL LIMIT 100;
SELECT cod_pa, id_ha_inicio, id_ha_fin, dia, cod_aula, COUNT(*) FROM public.planificacion_horario GROUP BY cod_pa, id_ha_inicio, id_ha_fin, dia, cod_aula HAVING COUNT(*) > 1;
SELECT 'planificacion_academica_cod_grupo_seq' as seq, last_value, is_called FROM public.planificacion_academica_cod_grupo_seq;