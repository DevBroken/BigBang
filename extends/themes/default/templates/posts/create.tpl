{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container container-md">
    <h1 class="mb-4">Crear Post</h1>

    {if isset($errors) && count($errors) > 0}
        <div class="alert alert-error mb-3">
            {foreach $errors as $error}
                <p class="alert-message">{$error}</p>
            {/foreach}
        </div>
    {/if}

    <form method="POST" action="/posts" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{$csrf}">

        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <label for="title" class="form-label form-label-required">Título</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        value="{$old.title|default:''}"
                        required
                        minlength="5"
                        maxlength="255"
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="category_id" class="form-label form-label-required">Categoría</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Selecciona una categoría</option>
                        {foreach $categories|default:[] as $category}
                            <option value="{$category.id}" {if ($old.category_id|default:'') == $category.id}selected{/if}>{$category.name}</option>
                        {/foreach}
                    </select>
                </div>

                <div class="form-group">
                    <label for="cover" class="form-label">Portada</label>
                    <input
                        type="file"
                        id="cover"
                        name="cover"
                        class="form-control"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                    >
                    <span class="form-help">Imagen de portada (opcional). También puedes indicar una URL.</span>
                </div>

                <div class="form-group">
                    <label for="cover_url" class="form-label">URL de portada (opcional)</label>
                    <input
                        type="url"
                        id="cover_url"
                        name="cover_url"
                        class="form-control"
                        value="{$old.cover_url|default:''}"
                        placeholder="https://..."
                    >
                </div>

                <div class="form-group">
                    <label for="excerpt" class="form-label">Extracto</label>
                    <textarea
                        id="excerpt"
                        name="excerpt"
                        class="form-textarea"
                        rows="2"
                        maxlength="500"
                    >{$old.excerpt|default:''}</textarea>
                    <span class="form-help">Breve descripción del post (opcional).</span>
                </div>

                <div class="form-group">
                    <label for="body" class="form-label form-label-required">Contenido</label>
                    <textarea
                        id="body"
                        name="body"
                        class="form-textarea easymde"
                        rows="10"
                        required
                        minlength="10"
                    >{$old.body|default:''}</textarea>
                </div>

                <div class="form-group">
                    <label for="tags" class="form-label">Tags</label>
                    <input
                        type="text"
                        id="tags"
                        name="tags"
                        class="form-control"
                        value="{$old.tags|default:''}"
                        placeholder="tag1, tag2, tag3"
                    >
                    <span class="form-help">Separa los tags con comas.</span>
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Estado</label>
                    <select id="status" name="status" class="form-select">
                        <option value="draft" {if ($old.status|default:'draft') == 'draft'}selected{/if}>Borrador</option>
                        <option value="published" {if ($old.status|default:'') == 'published'}selected{/if}>Publicado</option>
                    </select>
                </div>
            </div>

            <div class="card-footer">
                <div class="form-actions">
                    <a href="/posts" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar Post</button>
                </div>
            </div>
        </div>
    </form>
</div>

<link rel="stylesheet" href="{$site_url}assets/vendor/easymde/easymde.min.css">
<script src="{$site_url}assets/vendor/easymde/easymde.min.js"></script>
<script>
    document.querySelectorAll('.easymde').forEach(function (textarea) {
        new EasyMDE({
            element: textarea,
            spellChecker: false,
            placeholder: "Escribí tu publicación en Markdown..."
        });
    });
</script>
{/block}