<?php
namespace App\Controllers;

class APIController extends Controller {

      public function home($request, $response, $args) {
            $output = ['Back-end for '.$this->global['longProjectName'].' web application'];
            return $response
                        /*->withHeader('Access-Control-Allow-Origin', '*')
                        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
                        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS')*/
                        ->withJson($output, 200, JSON_PRETTY_PRINT);
      }

	public function getPDBList($request, $response, $args) {
            $output = $this->utils->getPDBList($args['id']);
            return $response->withJson($output, 200, JSON_PRETTY_PRINT);
      }	

      public function uploadPDB($request, $response, $args) {

            $input = $request->getParsedBody();
            // PDB codes go into the address of the PDB API: plain codes only
            $structures = $input['structures'] ?? null;
            if(!is_array($structures) || !$structures) $this->badRequest("Please select at least one structure;");
            foreach ($structures as $code) {
                  if(!is_string($code) || !preg_match('/^[A-Za-z0-9_.\-]{1,20}$/D', $code)) $this->badRequest("Invalid PDB code;");
            }
            list($status, $id, $message) = $this->projectsController->createNewProject(array_values($structures), 0);

            $output = ['status' => $status, 'id' => $id, 'message' => $message];
            return $response->withJson($output, 200, JSON_PRETTY_PRINT);
      }

      public function uploadFile($request, $response, $args) {
            $files = $request->getUploadedFiles();
            list($status, $id, $message) = $this->projectsController->createNewProject($files, 1);

            $output = ['status' => $status, 'id' => $id, 'message' => $message];
            return $response->withJson($output, 200, JSON_PRETTY_PRINT);
      }

      public function uploadTrajectory($request, $response, $args) {
            $files = $request->getUploadedFiles();
            $input = $request->getParsedBody();

            // the file is saved in a folder named after the project and the structure: both must be real ones
            $project = $this->getEditableProject($input['project'] ?? null);
            $structure = $this->checkStructure($project, $input['structure'] ?? null);
            if(count($files) !== 1 || !(reset($files) instanceof \Psr\Http\Message\UploadedFileInterface)) $this->badRequest("Please upload one trajectory file;");

            list($status, $id, $data, $message) = $this->trajectoriesController->addTrajectory(['project' => $project->_id, 'structure' => $structure], $files);

            $output = ['status' => $status, 'id' => $id, 'data' => $data, 'message' => $message];
            return $response->withJson($output, 200, JSON_PRETTY_PRINT);
      }

      public function getProjectInfo($request, $response, $args) {
            
            $output = $this->dataController->retrieveProjectInfo($args['id']);
            if(!$output) {
                  $code = 404;
                  $errMsg = "Requested project not found;";
	            throw new \Exception($errMsg, $code);
            }
            // a published project lists the forks made from it, which can be edited by whoever has their address
            if(($output->projectSettings->status ?? null) === 'rs') unset($output->projectSettings->children);
            return $response

                        /*->withHeader('Access-Control-Allow-Origin', 'https://mmb.irbbarcelona.org')
                        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
                        ->withHeader('Access-Control-Allow-Methods', 'GET')*/

                        ->withJson($output, 200, JSON_PRETTY_PRINT);

      }

      public function getFile($request, $response, $args) {

            $f = $this->dataController->retrieveData($args['id']);
            $i = $this->dataController->retrieveFileInfo($args['id']);

            $contentype = $this->utils->getContentType($i->file_type);
            $response = $response->withHeader('Content-Type', $contentype)
                        ->withHeader('Content-Description', 'File Transfer')
                        ->withHeader('Content-Disposition', 'attachment; filename="'.$i->name.'"')
                        ->withHeader('Cache-Control', 'must-revalidate, post-check=0, pre-check=0')

                        /*->withHeader('Access-Control-Allow-Origin', 'https://mmb.irbbarcelona.org')
                        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
                        ->withHeader('Access-Control-Allow-Methods', 'GET')*/

                        ->withHeader('Pragma', 'public');

            echo $f;

            return $response;
      }

      public function updateProject($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $input = $request->getParsedBody();
            if(!is_array($input)) $this->badRequest("Invalid data;");

            $data = $this->projectData($project, $input);
            if(!$data) $this->badRequest("No data to update;");

            list($status, $message) = $this->dataController->updateData($project->_id, $data);

            return $response->withJson(['status' => $status, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function shareProject($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);

            list($status, $project, $shortid, $message) = $this->projectsController->cloneProject($project->_id, 'share');

            return $response->withJson(['status' => $status, 'project' => $project, 'shortid' => $shortid, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function forkProject($request, $response, $args) {

            // the fork button is only shown on published projects that allow it
            $project = $this->getProject($args['id']);
            if(($project->projectSettings->status ?? null) !== 'rs' || ($project->projectSettings->forkable ?? false) !== true) {
                  throw new \Exception("This project can't be forked;", 403);
            }

            list($status, $project, $shortid, $message) = $this->projectsController->cloneProject($project->_id, 'fork');

            return $response->withJson(['status' => $status, 'project' => $project, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function newRepresentation($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $input = $request->getParsedBody();
            if(!is_string($input['name'] ?? null)) $this->badRequest("Invalid representation name;");

            list($status, $representation, $message) = $this->reprController->createRepresentation($project->_id, $input);

            return $response->withJson(['status' => $status, 'representation' => $representation, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function cloneRepresentation($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $input = $request->getParsedBody();
            $this->checkRepresentation($project, $input['id'] ?? null);

            list($status, $representation, $message) = $this->reprController->cloneRepresentation($project->_id, $input);

            return $response->withJson(['status' => $status, 'representation' => $representation, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function updateRepresentation($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $this->checkRepresentation($project, $args['repr']);
            $input = $request->getParsedBody();
            // each key is a property of the representation, or a path inside one (radius.cartoon.value)
            if(!is_array($input) || !$input) $this->badRequest("No data to update;");
            foreach ($input as $key => $value) {
                  if(!is_string($key) || $key === 'id' || !preg_match('/^[^$.]+(\.[^$.]+)*$/D', $key)) $this->badRequest("Invalid representation property;");
            }

            list($status, $message) = $this->reprController->updateRepresentation($project->_id, $args['repr'], $input);

            return $response->withJson(['status' => $status, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function deleteRepresentation($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $this->checkRepresentation($project, $args['repr']);

            list($status, $representation, $message) = $this->reprController->deleteRepresentation($project->_id, $args['repr']);

            return $response->withJson(['status' => $status, 'newCurrentRepresentation' => $representation,  'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function updateTrajectory($request, $response, $args) {

            $project = $this->getEditableProject($args['id']);
            $input = $request->getParsedBody();
            $structure = $this->checkStructure($project, $input['structure'] ?? null);
            if(!is_array($input['settings'] ?? null)) $this->badRequest("Invalid trajectory settings;");

            list($status, $message) = $this->trajectoriesController->updateTrajectory($project->_id, ['structure' => $structure, 'settings' => $input['settings']]);

            return $response->withJson(['status' => $status, 'message' => $message], 200, JSON_PRETTY_PRINT);

      }

      public function getProjectSettings($request, $response, $args) {

            // a list of project ids (the gallery)
            $input = $request->getParsedBody();
            if(!is_array($input) || !$input || count($input) > 100 || array_filter($input, fn($id) => !is_string($id))) $this->badRequest("Invalid list of projects;");

            list($status, $message) = $this->dataController->retrieveProjectSettings(array_values($input));

            return $response->withJson(['status' => $status, 'gallery' => $this->hideChildren($message)], 200, JSON_PRETTY_PRINT);

      }

      public function getPublicProjects($request, $response, $args) {

            list($status, $message) = $this->dataController->retrievePublicProjects(null);

            return $response->withJson(['status' => $status, 'projects' => $this->hideChildren($message)], 200, JSON_PRETTY_PRINT);

      }

      public function getIdFromShort($request, $response, $args) {

            list($status, $project) = $this->shortURLController->getProject($args['id']);

            return $response->withJson(['status' => $status, 'project' => $project], 200, JSON_PRETTY_PRINT);

      }

      // HELPERS

      private function badRequest($message) {
            throw new \Exception($message, 400);
      }

      private function getProject($id) {
            $project = is_string($id) && $id !== '' ? $this->dataController->retrieveProjectInfo($id) : false;
            if(!$project) throw new \Exception("Requested project not found;", 404);
            return $project;
      }

      // Anyone with the address of a project can edit it until it's published (shared):
      // the published copy (status 'rs') is read-only.
      private function getEditableProject($id) {
            $project = $this->getProject($id);
            if(($project->projectSettings->status ?? null) === 'rs') throw new \Exception("This project is published and can't be modified;", 403);
            return $project;
      }

      // a structure (file) of this project
      private function checkStructure($project, $structure) {
            if(!is_string($structure) || !in_array($structure, array_column((array) $project->files, 'id'), true)) throw new \Exception("Requested structure not found;", 404);
            return $structure;
      }

      // a representation of this project
      private function checkRepresentation($project, $repr) {
            if(!is_string($repr) || !in_array($repr, array_column((array) $project->representations, 'id'), true)) throw new \Exception("Requested representation not found;", 404);
            return $repr;
      }

      // the forks listed in a published project can be edited by whoever has their address
      private function hideChildren($projects) {
            foreach ($projects as $project) {
                  if(isset($project->projectSettings)) unset($project->projectSettings->children);
            }
            return $projects;
      }

      // The fields the editor saves with /update, and what each may hold; any other field is left out.
      // A project's status, children and dates are only changed by the API itself (sharing, forking).
      private function projectData($project, $input) {

            $data = [];
            foreach ($input as $key => $value) {
                  switch ($key) {
                        case 'orientation':
                              // the 4x4 matrix of the view
                              if($value !== null && !(is_array($value) && count($value) === 16 && array_is_list($value) && !array_filter($value, fn($v) => $v !== null && !is_int($v) && !is_float($v)))) $this->badRequest("Invalid orientation;");
                              $data[$key] = $value;
                              break;
                        case 'camera':
                              if(!in_array($value, ['orthographic', 'perspective'], true)) $this->badRequest("Invalid camera;");
                              $data[$key] = $value;
                              break;
                        case 'background':
                              if(!is_string($value) || !preg_match('/^#[0-9a-fA-F]{3,8}$/D', $value)) $this->badRequest("Invalid background colour;");
                              $data[$key] = $value;
                              break;
                        case 'currentStructure':
                              $data[$key] = $this->checkStructure($project, $value);
                              break;
                        case 'currentRepresentation':
                              if(!is_string($value) || strlen($value) > 64) $this->badRequest("Invalid representation;");
                              $data[$key] = $value;
                              break;
                        case 'superpositions':
                        case 'structure':
                        case 'settings':
                              if(!is_array($value) || !array_is_list($value)) $this->badRequest("Invalid $key;");
                              $data[$key] = $value;
                              break;
                        case 'measurements':
                              if(!is_array($value['distances'] ?? null) || !is_array($value['angles'] ?? null)) $this->badRequest("Invalid measurements;");
                              $data[$key] = ['distances' => $value['distances'], 'angles' => $value['angles']];
                              break;
                        case 'files':
                              // the viewer only works out the type of molecule: the files' names, formats
                              // and trajectory paths stay as the API saved them
                              if(!is_array($value)) $this->badRequest("Invalid files;");
                              foreach ($project->files as $i => $file) {
                                    foreach ($value as $item) {
                                          if(!is_array($item) || ($item['id'] ?? null) !== $file->id || !array_key_exists('type', $item)) continue;
                                          if(!in_array($item['type'], [null, 'protein', 'nucleic'], true)) $this->badRequest("Invalid file type;");
                                          $data["files.$i.type"] = $item['type'];
                                    }
                              }
                              break;
                        case 'projectSettings':
                              if(!is_array($value)) $this->badRequest("Invalid project settings;");
                              foreach ($value as $k => $v) {
                                    switch ($k) {
                                          case 'title':
                                                if(!is_string($v) || mb_strlen($v) > 1000) $this->badRequest("Invalid title;");
                                                $data["projectSettings.$k"] = $v;
                                                break;
                                          case 'caption':
                                                // shown as HTML to everyone who opens the project
                                                if($v !== null && (!is_string($v) || strlen($v) > 50000)) $this->badRequest("Invalid caption;");
                                                $data["projectSettings.$k"] = $v === null ? null : $this->utils->sanitizeHTML($v);
                                                break;
                                          case 'forkable':
                                          case 'public':
                                          case 'toasts':
                                                if(!is_bool($v)) $this->badRequest("Invalid $k setting;");
                                                $data["projectSettings.$k"] = $v;
                                                break;
                                    }
                              }
                              break;
                  }
            }
            return $data;

      }
}
