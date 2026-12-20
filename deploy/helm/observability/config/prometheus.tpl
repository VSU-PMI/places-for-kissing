global:
  scrape_interval: 15s
scrape_configs:
  - job_name: pfk-backend
    metrics_path: /metrics
    static_configs:
      {{- range list "auth" "catalog" "sales" "scheduling" }}
      - targets: [{{ printf "%s.%s.svc.%s:8080" . $.Release.Namespace $.Values.clusterDomain | quote }}]
        labels:
          service: {{ . | quote }}
          environment: {{ $.Values.environment | quote }}
      {{- end }}
  - job_name: kube-state-metrics
    static_configs:
      - targets: [{{ printf "%s-kube-state-metrics:8080" .Release.Name | quote }}]
    metric_relabel_configs:
      - source_labels: [container]
        regex: auth|catalog|sales|scheduling|frontend|nginx
        action: keep
  {{- if .Values.kubeletResourceMetrics }}
  - job_name: kubelet-resources
    scheme: https
    authorization:
      credentials_file: /var/run/secrets/kubernetes.io/serviceaccount/token
    tls_config:
      ca_file: /var/run/secrets/kubernetes.io/serviceaccount/ca.crt
    kubernetes_sd_configs:
      - role: node
    relabel_configs:
      - target_label: __address__
        replacement: kubernetes.default.svc:443
      - source_labels: [__meta_kubernetes_node_name]
        target_label: __metrics_path__
        replacement: /api/v1/nodes/$1/proxy/metrics/resource
    metric_relabel_configs:
      - source_labels: [namespace]
        regex: {{ .Release.Namespace | quote }}
        action: keep
      - source_labels: [container]
        regex: auth|catalog|sales|scheduling|frontend|nginx
        action: keep
      - source_labels: [__name__]
        regex: container_cpu_usage_seconds_total|container_memory_working_set_bytes
        action: keep
  {{- end }}
