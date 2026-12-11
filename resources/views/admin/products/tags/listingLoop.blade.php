<?php foreach($listing->items() as $row): ?>
<tr>
	<td>
		<div class="custom-control custom-checkbox">
			<input type="checkbox" class="custom-control-input listing_check" id="listing_check<?php echo $row->id ?>" value="<?php echo $row->id ?>">
			<label class="custom-control-label" for="listing_check<?php echo $row->id ?>"></label>
		</div>
	</td>
	<td><?php echo $row->id ?></td>
	<td><?php echo e($row->name) ?></td>
	<td><?php echo _dt($row->created_at) ?></td>
	<td><?php echo _dt($row->updated_at) ?></td>
	<td class="text-right">
		<?php if(Permissions::hasPermission('products', 'update') || Permissions::hasPermission('products', 'delete')): ?>
		<div class="dropdown">
			<a class="btn btn-sm btn-icon-only text-warning" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
				<i class="fas fa-ellipsis-v"></i>
			</a>
			<div class="dropdown-menu dropdown-menu-right dropdown-menu-arrow">
				<?php if(Permissions::hasPermission('products', 'update')): ?>
				<a class="dropdown-item" href="<?php echo route('admin.products.tags.edit', ['id' => $row->id]) ?>">
					<i class="fas fa-pencil-alt text-info"></i>
					<span class="status">Edit</span>
				</a>
				<?php endif; ?>
				<?php if(Permissions::hasPermission('products', 'delete')): ?>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item _delete" href="javascript:;" data-link="<?php echo route('admin.products.tags.delete', ['id' => $row->id]) ?>">
					<i class="fas fa-times text-danger"></i>
					<span class="status text-danger">Delete</span>
				</a>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
	</td>
</tr>
<?php endforeach; ?>
