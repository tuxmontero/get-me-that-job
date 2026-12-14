FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1

# CPU-only PyTorch keeps the optimizer image small; the optimizer does not use CUDA.
RUN pip install --no-cache-dir --index-url https://download.pytorch.org/whl/cpu "torch>=2.0" \
    && pip install --no-cache-dir "fsrs>=6,<7" "fsrs-optimizer>=6,<7" genanki==0.13.0

COPY docker/srs-tools/optimize.py /opt/optimize.py

WORKDIR /srs
ENTRYPOINT ["python", "/opt/optimize.py"]
